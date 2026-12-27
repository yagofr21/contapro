<?php

namespace App\Modules\Reading\Services;

use App\Models\User;
use App\Modules\Reading\Enums\HighlightKind;
use App\Modules\Reading\Models\AmazonSession;
use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\Finish;
use App\Modules\Reading\Models\Goal;
use App\Modules\Reading\Models\Highlight;
use App\Modules\Reading\Models\HighlightReview;
use App\Modules\Reading\Models\KindleState;
use App\Modules\Reading\Models\Session;
use App\Modules\Reading\Support\ClippingDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PDO;
use PDOException;
use ZipArchive;

/**
 * Traz o backup do ReadFlow (ReadFlow-atual.zip) para a conta da pessoa.
 *
 * Pode ser repetido: só o que falta é acrescentado e o que foi editado no ContaPro é mantido.
 */
class ReadFlowImporter
{
    private const string DATABASE = 'database/database.sqlite';

    private const string COVERS = 'storage/app/private/covers/';

    private const int MAX_DATABASE_BYTES = 67108864;

    private const int MAX_COVER_BYTES = 5242880;

    private const array COLUMNS = [
        'books' => ['id', 'title', 'page', 'total'],
        'clips' => ['id', 'book_id', 'fingerprint', 'kind', 'metadata', 'body'],
        'readings' => ['book_id', 'minutes', 'page', 'created_at'],
        'kindle_states' => ['book_id', 'kindle_id', 'position', 'furthest', 'last_ms', 'duration_ms', 'words', 'screen', 'screens', 'captured_at'],
        'amazon_sessions' => ['content_id', 'start_ms', 'day', 'duration_ms', 'batch', 'created_at'],
        'reading_goals' => ['year', 'minutes', 'books'],
        'finished_books' => ['book_id', 'year', 'finished_on', 'estimated'],
        'clip_reviews' => ['clip_id', 'reviewed', 'due', 'interval_days', 'question', 'reflection'],
    ];

    public function __construct(private readonly BookCatalog $catalog, private readonly CoverStorage $covers) {}

    /** @return array{books: int, highlights: int, records: int, covers: int} itens novos */
    public function import(User $user, string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('Arquivo ZIP inválido ou incompleto.');
        }

        try {
            $data = $this->read($zip);
            [$result, $books] = DB::transaction(fn (): array => $this->save($user, $data));

            return $result + ['covers' => $this->saveCovers($zip, $data['kindle_states'], $books)];
        } finally {
            $zip->close();
        }
    }

    /** @return array<string, list<array<string, mixed>>> */
    private function read(ZipArchive $zip): array
    {
        $stat = $zip->statName(self::DATABASE);
        if ($stat === false || $stat['size'] > self::MAX_DATABASE_BYTES) {
            throw new InvalidArgumentException('Este ZIP não é um backup do ReadFlow. Envie o arquivo ReadFlow-atual.zip.');
        }

        $file = (string) tempnam(sys_get_temp_dir(), 'readflow');
        try {
            $stream = $zip->getStream(self::DATABASE);
            if ($stream === false || file_put_contents($file, $stream) !== $stat['size']) {
                throw new InvalidArgumentException('O backup está incompleto. Gere outro no ReadFlow.');
            }
            fclose($stream);

            $source = new PDO('sqlite:'.$file, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
            // O arquivo vem de fora: nada nele pode gravar nem executar funções.
            $source->exec('PRAGMA trusted_schema = OFF');
            $source->exec('PRAGMA query_only = ON');
            $tables = $source->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
            if (array_diff(array_keys(self::COLUMNS), $tables) !== []) {
                throw new InvalidArgumentException('O backup é de uma versão diferente do ReadFlow. Abra o ReadFlow atualizado e gere outro.');
            }

            $data = [];
            foreach (self::COLUMNS as $table => $columns) {
                $data[$table] = $source->query('SELECT '.implode(', ', $columns).' FROM '.$table.' ORDER BY rowid')->fetchAll();
            }

            return $data;
        } catch (PDOException) {
            throw new InvalidArgumentException('Não foi possível ler o banco do backup. Gere outro no ReadFlow.');
        } finally {
            unset($source);
            @unlink($file);
        }
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $data
     * @return array{array{books: int, highlights: int, records: int}, array<int, Book>}
     */
    private function save(User $user, array $data): array
    {
        $before = Book::query()->whereBelongsTo($user)->count();
        $books = [];
        foreach ($data['books'] as $row) {
            $title = trim((string) $row['title']);
            if ($title === '') {
                continue;
            }
            $book = $this->catalog->resolve($user, $title);
            $book->update([
                'page' => max($book->page, $this->number($row['page'], 99999) ?? 0),
                'total_pages' => $book->total_pages ?? $this->number($row['total'], 99999),
            ]);
            $books[(int) $row['id']] = $book;
        }

        $highlights = $this->saveHighlights($user, $data, $books);
        $records = $this->saveSessions($user, $data['readings'], $books)
            + $this->saveStates($user, $data['kindle_states'], $books)
            + $this->saveAmazon($user, $data['amazon_sessions']);
        $this->saveFinishes($user, $data['finished_books'], $books);
        foreach ($data['reading_goals'] as $row) {
            Goal::query()->firstOrCreate(
                ['user_id' => $user->id, 'year' => $this->number($row['year'], 2100)],
                ['minutes' => $this->number($row['minutes'], 1440), 'books' => $this->number($row['books'], 99999)],
            );
        }

        return [['books' => Book::query()->whereBelongsTo($user)->count() - $before, 'highlights' => $highlights, 'records' => $records], $books];
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $data
     * @param  array<int, Book>  $books
     */
    private function saveHighlights(User $user, array $data, array $books): int
    {
        $rows = $fingerprints = [];
        foreach ($data['clips'] as $row) {
            $book = $books[(int) $row['book_id']] ?? null;
            if ($book === null || preg_match('/^[a-f0-9]{64}$/D', (string) $row['fingerprint']) !== 1) {
                continue;
            }
            $fingerprints[(int) $row['id']] = $row['fingerprint'];
            $rows[] = [
                'user_id' => $user->id, 'book_id' => $book->id, 'fingerprint' => $row['fingerprint'],
                'kind' => ($row['kind'] === 'Nota' ? HighlightKind::Note : HighlightKind::Highlight)->value,
                'metadata' => (string) $row['metadata'], 'body' => (string) $row['body'],
                'marked_on' => ClippingDate::parse((string) $row['metadata']), 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        $added = 0;
        foreach (array_chunk($rows, 200) as $chunk) {
            $added += Highlight::query()->insertOrIgnore($chunk);
        }

        $ids = Highlight::query()->where('user_id', $user->id)->pluck('id', 'fingerprint');
        foreach ($data['clip_reviews'] as $row) {
            $id = $ids[$fingerprints[(int) $row['clip_id']] ?? ''] ?? null;
            if ($id === null) {
                continue;
            }
            $review = HighlightReview::query()->firstOrNew(['highlight_id' => $id]);
            $reviewedOn = $this->date($row['reviewed']);
            if (! $review->exists || $review->reviewed_on < $reviewedOn) {
                $review->fill([
                    'user_id' => $user->id, 'reviewed_on' => $reviewedOn, 'due_on' => $this->date($row['due']),
                    'interval_days' => $this->number($row['interval_days'], 365) ?? 1,
                    'question' => $row['question'], 'reflection' => $row['reflection'],
                ])->save();
            }
        }

        return $added;
    }

    /**
     * @param  list<array<string, mixed>>  $readings
     * @param  array<int, Book>  $books
     */
    private function saveSessions(User $user, array $readings, array $books): int
    {
        $rows = [];
        foreach ($readings as $row) {
            $book = $books[(int) $row['book_id']] ?? null;
            if ($book !== null) {
                $rows[] = [
                    'user_id' => $user->id, 'book_id' => $book->id,
                    'minutes' => $this->number($row['minutes'], 1440) ?? 0, 'page' => $this->number($row['page'], 99999) ?? 0,
                    'read_at' => $this->moment($row['created_at']),
                    'client_key' => 'readflow:'.sha1(implode('|', [$book->id, $row['created_at'], $row['minutes'], $row['page']])),
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }

        return $rows === [] ? 0 : array_sum(array_map(fn (array $chunk): int => Session::query()->insertOrIgnore($chunk), array_chunk($rows, 500)));
    }

    /**
     * @param  list<array<string, mixed>>  $states
     * @param  array<int, Book>  $books
     */
    private function saveStates(User $user, array $states, array $books): int
    {
        $rows = [];
        foreach ($states as $row) {
            $book = $books[(int) $row['book_id']] ?? null;
            if ($book === null || $this->kindleId($row['kindle_id']) === null) {
                continue;
            }
            $values = ['user_id' => $user->id, 'book_id' => $book->id, 'kindle_id' => $row['kindle_id'], 'captured_at' => $this->moment($row['captured_at'])];
            foreach (['position', 'furthest', 'last_ms', 'duration_ms', 'words'] as $field) {
                $values[$field] = $this->number($row[$field], 10 ** 13);
            }
            $rows[] = ['position' => $values['position'] ?? 0] + $values + [
                'screen' => $this->number($row['screen'], 50000), 'screens' => $this->number($row['screens'], 50000),
            ];
        }

        return $rows === [] ? 0 : array_sum(array_map(fn (array $chunk): int => KindleState::query()->insertOrIgnore($chunk), array_chunk($rows, 500)));
    }

    /** @param  list<array<string, mixed>>  $sessions */
    private function saveAmazon(User $user, array $sessions): int
    {
        $added = 0;
        foreach (array_chunk($sessions, 500) as $chunk) {
            $added += AmazonSession::query()->insertOrIgnore(array_map(function (array $row) use ($user): array {
                $contentId = substr((string) $row['content_id'], 0, 160);
                $duration = $this->number($row['duration_ms'], 86400000) ?? 0;

                return [
                    'user_id' => $user->id, 'content_id' => $contentId, 'start_ms' => (int) $row['start_ms'],
                    'fingerprint' => AmazonSession::fingerprint($contentId, (int) $row['start_ms'], $duration),
                    'day' => $this->date($row['day']), 'duration_ms' => $duration,
                    'batch' => preg_match('/^[a-f0-9-]{36}$/iD', (string) $row['batch']) === 1 ? $row['batch'] : throw $this->corrupted(),
                    'created_at' => $this->moment($row['created_at']),
                ];
            }, $chunk));
        }

        return $added;
    }

    /**
     * @param  list<array<string, mixed>>  $finishes
     * @param  array<int, Book>  $books
     */
    private function saveFinishes(User $user, array $finishes, array $books): void
    {
        foreach ($finishes as $row) {
            $book = $books[(int) $row['book_id']] ?? null;
            if ($book === null || $book->finish_dismissed) {
                continue;
            }
            $estimated = (bool) $row['estimated'];
            if ($estimated && $book->finishes()->exists()) {
                continue;
            }
            if (! $estimated) {
                // Uma data confirmada no ReadFlow substitui a estimativa trazida antes.
                $book->finishes()->where('estimated', true)->delete();
            }
            Finish::query()->firstOrCreate(
                ['book_id' => $book->id, 'year' => $this->number($row['year'], 2100)],
                ['user_id' => $user->id, 'finished_on' => $row['finished_on'] === null ? null : $this->date($row['finished_on']), 'estimated' => $estimated],
            );
        }
    }

    /**
     * Capas enviadas à mão no ReadFlow têm prioridade sobre as do aparelho. As já existentes aqui ficam.
     *
     * @param  list<array<string, mixed>>  $states
     * @param  array<int, Book>  $books
     */
    private function saveCovers(ZipArchive $zip, array $states, array $books): int
    {
        $kindleIds = array_column($states, 'kindle_id', 'book_id');
        $added = 0;
        foreach ($books as $oldId => $book) {
            if ($book->cover_path !== null) {
                continue;
            }
            $kindleId = $this->kindleId($kindleIds[$oldId] ?? null);
            foreach (["manual-$oldId.image", $kindleId === null ? null : "$kindleId.jpg"] as $name) {
                $stat = $name === null ? false : $zip->statName(self::COVERS.$name);
                if ($stat === false || $stat['size'] > self::MAX_COVER_BYTES) {
                    continue;
                }
                try {
                    $this->covers->put($book, (string) $zip->getFromName($stat['name']));
                    $added++;
                    break;
                } catch (InvalidArgumentException) {
                    // Uma capa ilegível não impede a leitura de entrar.
                    continue;
                }
            }
        }

        return $added;
    }

    private function kindleId(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^(?:[a-zA-Z0-9]{10}|[a-fA-F0-9]{32})$/D', $value) === 1 ? $value : null;
    }

    private function number(mixed $value, int $max): ?int
    {
        if ($value === null) {
            return null;
        }

        return is_numeric($value) && $value >= 0 && $value <= $max ? (int) $value : throw $this->corrupted();
    }

    private function date(mixed $value): string
    {
        $date = substr((string) $value, 0, 10);

        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            ? $date : throw $this->corrupted();
    }

    /** O ReadFlow grava os horários em UTC. */
    private function moment(mixed $value): CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', (string) $value) === 1
            ? CarbonImmutable::parse((string) $value, 'UTC')->setTimezone(config('app.timezone')) : throw $this->corrupted();
    }

    private function corrupted(): InvalidArgumentException
    {
        return new InvalidArgumentException('O backup tem valores que não reconheço. Nada foi importado. Gere outro no ReadFlow.');
    }
}
