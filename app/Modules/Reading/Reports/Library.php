<?php

namespace App\Modules\Reading\Reports;

use App\Models\User;
use App\Modules\Reading\Enums\Shelf;
use App\Modules\Reading\Models\AmazonSession;
use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\KindleState;
use Illuminate\Support\Collection;

/**
 * Separa os livros em estantes e resume o andamento de cada um.
 *
 * @phpstan-type BookCard array{id: int, title: string, cover: string|null, shelf: string, shelf_label: string, percent: int|null, approximate: bool, ms: int, highlights: int, last_read: int, finished: array{year: int, date: string|null, estimated: bool}|null}
 */
class Library
{
    /** @return Collection<int, covariant BookCard> livros da pessoa, do lido mais recentemente ao mais antigo */
    public function cards(User $user): Collection
    {
        $books = Book::query()->whereBelongsTo($user)->withCount('highlights')->withSum('sessions', 'minutes')->withMax('sessions', 'read_at')
            ->with(['finishes', 'kindleStates' => fn ($query) => $query->orderByDesc('captured_at')->orderByDesc('id')])->orderByDesc('id')->get();
        $amazon = AmazonSession::query()->where('user_id', $user->id)->toBase()
            ->selectRaw('content_id, max(start_ms) as last, sum(duration_ms) as total')->groupBy('content_id')->get()->keyBy('content_id');

        return $books->map(fn (Book $book): array => $this->card($book, $amazon))->sortByDesc('last_read')->values();
    }

    /**
     * @param  Collection<int|string, \stdClass>  $amazon  totais por identificador do livro na Amazon
     * @return BookCard
     */
    private function card(Book $book, Collection $amazon): array
    {
        $state = $book->kindleStates->first();
        $sessions = $state === null ? null : $amazon->get($state->kindle_id);
        $finish = $book->finishes->sortByDesc('year')->first();
        $shelf = match (true) {
            $finish !== null => Shelf::Finished,
            $sessions !== null || $this->wasStarted($book) => Shelf::Reading,
            default => Shelf::Unread,
        };
        [$percent, $approximate] = $this->progress($book, $state);
        $manualAt = $book->getAttribute('sessions_max_read_at');

        return [
            'id' => $book->id, 'title' => $book->shortTitle(), 'cover' => $book->coverUrl(),
            'shelf' => $shelf->value, 'shelf_label' => $shelf->bookLabel(),
            'percent' => $percent, 'approximate' => $approximate,
            // Fontes que podem repetir a mesma leitura não são somadas.
            'ms' => max((int) $state?->duration_ms, (int) ($sessions->total ?? 0), (int) $book->getAttribute('sessions_sum_minutes') * 60000),
            'highlights' => (int) $book->getAttribute('highlights_count'),
            'last_read' => max((int) $state?->last_ms, (int) ($sessions->last ?? 0), $manualAt === null ? 0 : strtotime((string) $manualAt) * 1000),
            'finished' => $finish === null ? null : ['year' => $finish->year, 'date' => $finish->finished_on, 'estimated' => $finish->estimated],
        ];
    }

    /** @return array{int|null, bool} percentual lido e se ele é uma estimativa pelas telas do Kindle */
    public function progress(Book $book, ?KindleState $state): array
    {
        if ($state?->screen && $state->screens) {
            return [min(100, (int) round(100 * $state->screen / $state->screens)), true];
        }

        return [$book->total_pages && $book->page ? min(100, (int) round(100 * $book->page / $book->total_pages)) : null, false];
    }

    private function wasStarted(Book $book): bool
    {
        if ($book->page > 0 || (int) $book->getAttribute('sessions_sum_minutes') > 0 || (int) $book->getAttribute('highlights_count') > 0) {
            return true;
        }

        // O Kindle pode gravar uma posição inicial só por abrir o livro; é preciso haver avanço.
        $newer = [];
        foreach ($book->kindleStates as $state) {
            $later = $newer[$state->kindle_id] ?? null;
            if ($state->duration_ms > 0 || $state->words > 0 || $state->screen > 1 || ($later > 1 && $later > $state->position)) {
                return true;
            }
            $newer[$state->kindle_id] = $state->position;
        }

        return false;
    }
}
