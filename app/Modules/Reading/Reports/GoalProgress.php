<?php

namespace App\Modules\Reading\Reports;

use App\Models\User;
use App\Modules\Reading\Models\Finish;
use App\Modules\Reading\Models\Goal;

/** Compara o que foi lido com a meta do ano. Só dias com tempo medido contam para a meta diária. */
class GoalProgress
{
    /** @return array{year: int, minutes: int|null, books: int|null, finished: int, estimated: int, hits: int, measured: int} */
    public function forYear(User $user, int $year, PeriodReport $report): array
    {
        $goal = Goal::query()->where('user_id', $user->id)->where('year', $year)->first();
        $finishes = Finish::query()->where('user_id', $user->id)->where('year', $year);
        $hits = $measured = 0;
        foreach (array_keys($report->days) as $date) {
            $ms = str_starts_with($date, (string) $year) ? $report->dayMs($date) : 0;
            $measured += (int) ($ms > 0);
            $hits += (int) ($goal !== null && $ms >= $goal->minutes * 60000);
        }

        return [
            'year' => $year, 'minutes' => $goal?->minutes, 'books' => $goal?->books,
            'finished' => (clone $finishes)->count(), 'estimated' => (clone $finishes)->where('estimated', true)->count(),
            'hits' => $hits, 'measured' => $measured,
        ];
    }
}
