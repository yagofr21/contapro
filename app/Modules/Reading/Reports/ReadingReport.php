<?php

namespace App\Modules\Reading\Reports;

use App\Models\User;
use App\Modules\Reading\Enums\HighlightKind;
use App\Modules\Reading\Models\AmazonSession;
use App\Modules\Reading\Models\Book;
use App\Modules\Reading\Models\Highlight;
use App\Modules\Reading\Models\KindleState;
use App\Modules\Reading\Models\Session;
use Carbon\CarbonImmutable;

/**
 * Junta marcações, sessões manuais, histórico da Amazon e o contador do Kindle por dia.
 *
 * Em cada semana, um livro com sessões da Amazon usa só essa fonte para o tempo do Kindle.
 *
 * @phpstan-import-type Entry from PeriodReport
 */
class ReadingReport
{
    /** As datas são dias do calendário da pessoa, no formato Y-m-d. */
    public function forPeriod(User $user, string $start, string $end): PeriodReport
    {
        $zone = $user->localTimezone();
        $today = $user->today()->toDateString();
        // Semanas inteiras mantêm a mesma prioridade entre Amazon e USB em qualquer período.
        $first = CarbonImmutable::parse($start, 'UTC')->startOfWeek(CarbonImmutable::MONDAY);
        $last = CarbonImmutable::parse($end, 'UTC')->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();
        $days = $weeks = [];
        for ($day = $first; $day <= $last; $day = $day->addDay()) {
            $days[$day->toDateString()] = [];
            $weeks[$day->toDateString()] = $day->format('o-W');
        }
        [$from, $to] = [$first->toDateString(), $last->toDateString()];

        $add = function (string $date, int|string $book, string $field, int $amount) use (&$days, $today): void {
            if (isset($days[$date]) && $date <= $today && $amount > 0) {
                $days[$date][$book] ??= PeriodReport::EMPTY;
                $days[$date][$book][$field] += $amount;
            }
        };

        foreach (Highlight::query()->where('user_id', $user->id)->whereBetween('marked_on', [$from, $to])->get(['book_id', 'kind', 'marked_on']) as $highlight) {
            $add((string) $highlight->marked_on, $highlight->book_id, $highlight->kind === HighlightKind::Note ? 'notes' : 'highlights', 1);
        }

        $sessions = Session::query()->where('user_id', $user->id)
            ->where('read_at', '>=', CarbonImmutable::parse($from, $zone)->setTimezone(config('app.timezone')))
            ->where('read_at', '<', CarbonImmutable::parse($to, $zone)->addDay()->setTimezone(config('app.timezone')))
            ->get(['book_id', 'minutes', 'read_at']);
        foreach ($sessions as $session) {
            $add($session->read_at->setTimezone($zone)->toDateString(), $session->book_id, 'manual', $session->minutes * 60000);
        }

        $titles = Book::query()->whereBelongsTo($user)->get(['id', 'title'])->mapWithKeys(fn (Book $book): array => [$book->id => $book->shortTitle()])->all();
        $states = KindleState::query()->where('user_id', $user->id)->orderBy('captured_at')->orderBy('id')->get(['kindle_id', 'book_id', 'last_ms', 'duration_ms', 'captured_at']);
        $bookIds = $states->pluck('book_id', 'kindle_id');
        $fromAmazon = [];
        $amazon = AmazonSession::query()->where('user_id', $user->id)->whereBetween('day', [$from, $to])->toBase()
            ->selectRaw('day, content_id, sum(duration_ms) as duration')->groupBy('day', 'content_id')->get();
        foreach ($amazon as $row) {
            $date = substr((string) $row->day, 0, 10);
            $key = $bookIds[$row->content_id] ?? 'amz-'.$row->content_id;
            $titles[$key] ??= 'ID Amazon · '.$row->content_id;
            $add($date, $key, 'amazon', (int) $row->duration);
            $fromAmazon[$weeks[$date]][$key] = true;
        }

        $undated = [];
        $previous = [];
        foreach ($states as $state) {
            $before = $previous[$state->kindle_id] ?? null;
            $previous[$state->kindle_id] = $state;
            if ($state->last_ms !== null && $state->last_ms !== $before?->last_ms) {
                $add(CarbonImmutable::createFromTimestampMs($state->last_ms, $zone)->toDateString(), $state->book_id, 'positions', 1);
            }
            if ($before?->duration_ms === null || $state->duration_ms === null || $state->duration_ms <= $before->duration_ms) {
                continue;
            }
            $delta = $state->duration_ms - $before->duration_ms;
            $captured = $state->captured_at->setTimezone($zone)->toDateString();
            $capturedBefore = $before->captured_at->setTimezone($zone)->toDateString();
            $week = $weeks[$captured] ?? null;
            if ($week === null || isset($fromAmazon[$week][$state->book_id])) {
                continue;
            }
            if ($captured === $capturedBefore) {
                $add($captured, $state->book_id, 'usb', $delta);
            } elseif (($weeks[$capturedBefore] ?? null) === $week) {
                // O contador prova o tempo da semana, mas não o dia da leitura.
                $undated[$week] = ($undated[$week] ?? 0) + $delta;
            }
        }

        $inside = array_filter($days, fn (string $date): bool => $date >= $start && $date <= $end, ARRAY_FILTER_USE_KEY);
        $wholeWeeks = array_filter(array_count_values(array_intersect_key($weeks, $inside)), fn (int $count): bool => $count === 7);

        return new PeriodReport($inside, $titles, array_sum(array_intersect_key($undated, $wholeWeeks)));
    }

    /** Dias seguidos com leitura até hoje. Um dia de hoje ainda sem registro não quebra a sequência. */
    public function currentStreak(User $user): int
    {
        $today = CarbonImmutable::parse($user->today()->toDateString(), 'UTC');
        for ($weeks = 8; ; $weeks *= 2) {
            $report = $this->forPeriod($user, $today->subWeeks($weeks)->toDateString(), $today->toDateString());
            $day = $report->isActive($today->toDateString()) ? $today : $today->subDay();
            $streak = 0;
            while ($report->isActive($day->toDateString())) {
                $streak++;
                $day = $day->subDay();
            }
            if (isset($report->days[$day->toDateString()])) {
                return $streak;
            }
        }
    }
}
