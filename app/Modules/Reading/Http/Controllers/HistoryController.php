<?php

namespace App\Modules\Reading\Http\Controllers;

use App\Modules\Reading\Reports\GoalProgress;
use App\Modules\Reading\Reports\PeriodReport;
use App\Modules\Reading\Reports\ReadingReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends ReadingController
{
    public function __invoke(Request $request, ReadingReport $reports, GoalProgress $goals): Response
    {
        $user = $request->user();
        $today = $user->today();
        $period = in_array($request->query('periodo'), ['semana', 'ano'], true) ? $request->query('periodo') : 'mes';
        $input = $request->query('data');
        $valid = is_string($input) && preg_match('/^(19|20)\d{2}-\d{2}-\d{2}$/D', $input) === 1
            && checkdate((int) substr($input, 5, 2), (int) substr($input, 8, 2), (int) substr($input, 0, 4)) && $input <= $today->toDateString();
        $date = $valid ? CarbonImmutable::parse($input) : $today;

        [$start, $end, $previous, $next] = match ($period) {
            'semana' => [$date->startOfWeek(CarbonImmutable::MONDAY), $date->endOfWeek(CarbonImmutable::SUNDAY), $date->subWeek(), $date->addWeek()->startOfWeek(CarbonImmutable::MONDAY)],
            'ano' => [$date->startOfYear(), $date->endOfYear(), $date->subYearNoOverflow()->startOfYear(), $date->addYearNoOverflow()->startOfYear()],
            default => [$date->startOfMonth(), $date->endOfMonth(), $date->subMonthNoOverflow()->startOfMonth(), $date->addMonthNoOverflow()->startOfMonth()],
        };
        $report = $reports->forPeriod($user, $start->toDateString(), $end->toDateString());
        // Na semana da virada, vale a meta do ano em que a semana termina ou de hoje.
        $goal = $goals->forYear($user, min($end->year, $today->year), $report);

        return Inertia::render('Reading/History', [
            'today' => $today->toDateString(),
            'period' => $period,
            'date' => $date->toDateString(),
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'previous' => $previous->year >= 1900 ? $previous->toDateString() : null,
            'next' => $next <= $today ? $next->toDateString() : null,
            'summary' => [
                'ms' => $report->totalMs() + $report->undatedMs, 'undated_ms' => $report->undatedMs,
                'active' => $report->activeDays(), 'timed' => $report->timedDays(), 'streak' => $report->longestStreak(),
            ],
            'goal' => $goal,
            'books' => $this->books($report),
            'days' => $period === 'ano' ? [] : $this->days($report),
            'months' => $period === 'ano' ? $this->months($report) : [],
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function books(PeriodReport $report): array
    {
        return array_map(fn (array $book): array => $book + ['id' => is_int($book['key']) ? $book['key'] : null], $report->books());
    }

    /** @return list<array<string, mixed>> */
    private function days(PeriodReport $report): array
    {
        $days = [];
        foreach ($report->days as $date => $entries) {
            $books = [];
            foreach ($entries as $key => $entry) {
                $books[] = [
                    'key' => $key, 'id' => is_int($key) ? $key : null, 'title' => $report->titles[$key], 'ms' => PeriodReport::entryMs($entry),
                    'kindle_ms' => $entry['amazon'] + $entry['usb'], 'manual_ms' => $entry['manual'],
                    'highlights' => $entry['highlights'], 'notes' => $entry['notes'],
                ];
            }
            $days[] = ['date' => $date, 'ms' => $report->dayMs($date), 'books' => $books];
        }

        return $days;
    }

    /** @return list<array{month: string, ms: int, active: int}> */
    private function months(PeriodReport $report): array
    {
        $months = [];
        foreach (array_keys($report->days) as $date) {
            $month = substr($date, 0, 7);
            $months[$month] ??= ['month' => $month, 'ms' => 0, 'active' => 0];
            $months[$month]['ms'] += $report->dayMs($date);
            $months[$month]['active'] += (int) $report->isActive($date);
        }

        return array_values($months);
    }
}
