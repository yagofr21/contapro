<?php

namespace App\Modules\Reading\Services;

use App\Models\User;
use App\Modules\Reading\Enums\HighlightKind;
use App\Modules\Reading\Models\Highlight;
use App\Modules\Reading\Support\ClippingDate;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Importa destaques e notas do arquivo My Clippings.txt. Repetir o arquivo não duplica marcações. */
class ClippingsImporter
{
    public function __construct(private readonly BookCatalog $catalog) {}

    /** @return int marcações novas */
    public function import(User $user, string $raw): int
    {
        if (! mb_check_encoding($raw, 'UTF-8')) {
            throw new InvalidArgumentException('Use o arquivo original do Kindle, em UTF-8.');
        }

        $entries = $this->parse($raw);
        if ($entries === []) {
            throw new InvalidArgumentException('Nenhum destaque ou nota reconhecido. Confira se este é o arquivo My Clippings.txt.');
        }

        return DB::transaction(function () use ($user, $entries): int {
            $books = [];
            $added = 0;
            foreach (array_chunk($entries, 200) as $chunk) {
                $rows = [];
                foreach ($chunk as $entry) {
                    $books[$entry['title']] ??= $this->catalog->resolve($user, $entry['title'])->id;
                    $rows[] = [
                        'user_id' => $user->id, 'book_id' => $books[$entry['title']],
                        'fingerprint' => Highlight::fingerprint($entry['title'], $entry['metadata'], $entry['body']),
                        'kind' => $entry['kind']->value, 'metadata' => $entry['metadata'], 'body' => $entry['body'],
                        'marked_on' => ClippingDate::parse($entry['metadata']), 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
                $added += Highlight::query()->insertOrIgnore($rows);
            }

            return $added;
        });
    }

    /** @return list<array{title: string, metadata: string, body: string, kind: HighlightKind}> */
    private function parse(string $raw): array
    {
        $entries = [];
        $blocks = preg_split('/^={10,}\h*$/m', str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $raw)) ?: [];
        foreach ($blocks as $block) {
            [$title, $metadata, $body] = array_map(trim(...), array_pad(explode("\n", trim(str_replace("\u{FEFF}", '', $block)), 3), 3, ''));
            // Marcadores de página não têm texto e ficam de fora.
            if ($title === '' || $body === '' || preg_match('/^-\s*.*?(destaque|realce|sublinhad[oa]|highlight|nota|note|anotação|marcação)/iu', $metadata, $match) !== 1) {
                continue;
            }
            $kind = preg_match('/nota|note|anotação/iu', $match[1]) === 1 ? HighlightKind::Note : HighlightKind::Highlight;
            $entries[] = compact('title', 'metadata', 'body', 'kind');
        }

        return $entries;
    }
}
