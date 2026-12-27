<?php

namespace App\Modules\Reading\Services;

use App\Models\User;
use App\Modules\Reading\Models\AmazonSession;
use App\Modules\Reading\Models\KindleState;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Guarda a prévia por 30 minutos e grava as sessões só depois da confirmação.
 *
 * @phpstan-import-type AmazonRow from AmazonReader
 *
 * @phpstan-type AmazonPreview array{token: string, files: int, invalid: int, duplicates: int, count: int, ms: int, first: string|null, last: string|null, unmatched: int, books: list<array{name: string, count: int, ms: int}>}
 */
class AmazonImporter
{
    public function __construct(private readonly AmazonReader $reader) {}

    public function preview(User $user, string $path, string $sourceZone): void
    {
        $this->discard($user);
        $data = $this->reader->parse($path, $sourceZone, $user->localTimezone());
        $rows = $data['rows'];
        foreach (array_chunk(array_keys($rows), 500) as $fingerprints) {
            foreach (AmazonSession::query()->where('user_id', $user->id)->whereIn('fingerprint', $fingerprints)->pluck('fingerprint') as $known) {
                unset($rows[$known]);
            }
        }

        $titles = KindleState::query()->where('reading_kindle_states.user_id', $user->id)
            ->join('reading_books', 'reading_books.id', '=', 'book_id')->pluck('title', 'kindle_id');
        /** @var Collection<string, AmazonRow> $sessions */
        $sessions = collect($rows);
        $books = $sessions->groupBy('content_id')->map(fn (Collection $group, string $id): array => [
            'name' => $titles[$id] ?? 'ID Amazon · '.$id, 'count' => $group->count(), 'ms' => (int) $group->sum('duration_ms'),
        ])->sortByDesc('ms');

        $preview = [
            'token' => Str::random(40), 'files' => $data['files'], 'invalid' => $data['invalid'],
            'duplicates' => $data['duplicates'] + count($data['rows']) - count($rows),
            'count' => count($rows), 'ms' => (int) $sessions->sum('duration_ms'),
            'first' => $sessions->min('day'), 'last' => $sessions->max('day'),
            'unmatched' => $books->keys()->reject(fn (string $id): bool => isset($titles[$id]))->count(),
            'books' => $books->take(100)->values()->all(),
        ];
        // Texto puro porque o cache também pode estar em uma coluna do banco.
        $payload = base64_encode((string) gzcompress((string) json_encode(array_map(array_values(...), array_values($rows)))));
        Cache::put($this->key($user), ['preview' => $preview, 'rows' => $payload], now()->addMinutes(30));
    }

    /** @return AmazonPreview|null */
    public function pending(User $user): ?array
    {
        return Cache::get($this->key($user))['preview'] ?? null;
    }

    /** @return int|null sessões gravadas, ou nulo quando a prévia expirou */
    public function confirm(User $user, string $token): ?int
    {
        $pending = Cache::get($this->key($user));
        if (! is_array($pending) || ! hash_equals($pending['preview']['token'], $token)) {
            return null;
        }

        $batch = (string) Str::uuid();
        $added = 0;
        $rows = json_decode((string) gzuncompress((string) base64_decode($pending['rows'])), true);
        foreach (array_chunk($rows, 500) as $chunk) {
            $added += AmazonSession::query()->insertOrIgnore(array_map(fn (array $row): array => [
                'user_id' => $user->id, 'fingerprint' => AmazonSession::fingerprint($row[0], $row[1], $row[3]),
                'content_id' => $row[0], 'start_ms' => $row[1], 'day' => $row[2], 'duration_ms' => $row[3],
                'batch' => $batch, 'created_at' => now(),
            ], $chunk));
        }
        $this->discard($user);

        return $added;
    }

    public function discard(User $user): void
    {
        Cache::forget($this->key($user));
    }

    private function key(User $user): string
    {
        return "reading:amazon-preview:{$user->id}";
    }
}
