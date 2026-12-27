<?php

namespace App\Modules\Reading\Services;

use App\Models\User;
use App\Modules\Reading\Enums\HighlightKind;
use App\Modules\Reading\Enums\ReviewRating;
use App\Modules\Reading\Models\Highlight;
use App\Modules\Reading\Models\HighlightReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Revisão espaçada: até três destaques por dia, com prioridade para os agendados. */
class ReviewDeck
{
    public const int DAILY_LIMIT = 3;

    private const array COMMON_WORDS = ['sobre', 'quando', 'muito', 'todos', 'entre', 'ainda', 'assim', 'porque', 'mesmo', 'tambem', 'aquele', 'aquela', 'outra', 'outro', 'depois', 'antes', 'sempre', 'apenas', 'entao', 'sendo', 'desta', 'deste'];

    public function doneToday(User $user): int
    {
        return HighlightReview::query()->where('user_id', $user->id)->where('reviewed_on', $user->today()->toDateString())->count();
    }

    /** @return Collection<int, Highlight> */
    public function pending(User $user): Collection
    {
        $limit = max(0, self::DAILY_LIMIT - $this->doneToday($user));

        return $this->highlights($user)->with(['book', 'review'])
            ->leftJoin('reading_highlight_reviews as reviews', 'reviews.highlight_id', '=', 'reading_highlights.id')
            ->where(fn ($query) => $query->whereNull('reviews.due_on')->orWhere('reviews.due_on', '<=', $user->today()->toDateString()))
            ->orderByRaw('case when reviews.due_on is null then 1 else 0 end')->orderBy('reviews.due_on')->orderBy('reading_highlights.id')
            ->limit($limit)->get('reading_highlights.*');
    }

    public function nextDue(User $user): ?string
    {
        return HighlightReview::query()->where('user_id', $user->id)->where('due_on', '>', $user->today()->toDateString())->min('due_on');
    }

    /** O mesmo destaque durante todo o dia. */
    public function quoteOfTheDay(User $user): ?Highlight
    {
        $count = $this->highlights($user)->count();

        return $count === 0 ? null : $this->highlights($user)->with('book')->orderBy('id')->offset(crc32($user->today()->toDateString()) % $count)->first();
    }

    /** @return string|null data da próxima revisão, ou nulo quando o destaque não é mais o da vez */
    public function review(User $user, int $highlightId, ReviewRating $rating, ?string $question, ?string $reflection): ?string
    {
        return DB::transaction(function () use ($user, $highlightId, $rating, $question, $reflection): ?string {
            // Serializa envios repetidos do mesmo formulário.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $highlight = $this->pending($user)->first();
            if ($highlight?->id !== $highlightId) {
                return null;
            }
            $interval = $rating->nextInterval($highlight->review->interval_days ?? 0);
            $due = $user->today()->addDays($interval)->toDateString();
            HighlightReview::query()->updateOrCreate(['highlight_id' => $highlight->id], [
                'user_id' => $user->id, 'reviewed_on' => $user->today()->toDateString(), 'due_on' => $due,
                'interval_days' => $interval, 'question' => $question, 'reflection' => $reflection,
            ]);

            return $due;
        });
    }

    /**
     * Destaque de outro livro que divide pelo menos duas palavras relevantes com este.
     *
     * @return array{title: string, body: string, words: list<string>}|null
     */
    public function related(Highlight $highlight): ?array
    {
        $words = $this->keywords($highlight->body);
        $best = null;
        foreach ($this->highlights($highlight->book->user)->with('book')->where('book_id', '!=', $highlight->book_id)->lazyById(500) as $candidate) {
            $shared = array_values(array_intersect($words, $this->keywords($candidate->body)));
            if (count($shared) >= 2 && count($shared) > count($best['words'] ?? [])) {
                $best = ['title' => $candidate->book->shortTitle(), 'body' => $candidate->body, 'words' => $shared];
            }
        }

        return $best;
    }

    /** @return Builder<Highlight> */
    private function highlights(User $user): Builder
    {
        return Highlight::query()->where('reading_highlights.user_id', $user->id)->where('kind', HighlightKind::Highlight);
    }

    /** @return list<string> */
    private function keywords(string $text): array
    {
        $words = array_filter(str_word_count(Str::lower(Str::ascii($text)), 1), fn (string $word): bool => strlen($word) >= 5 && ! in_array($word, self::COMMON_WORDS, true));

        return array_values(array_unique($words));
    }
}
