<?php

namespace App\Modules\Planning\Progress;

use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Models\Goal;
use Carbon\CarbonImmutable;

/**
 * Traduz a agenda versionada em dias previstos.
 */
final class ScheduleCalculator
{
    /**
     * Dias dentro da vigência, sem pausa. Para agenda com dias definidos, só os dias programados.
     *
     * @return list<CarbonImmutable>
     */
    public function plannedDates(Goal $goal, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $dates = [];
        $date = $from->max($goal->starts_on);
        $last = $to->min($goal->ends_on);

        for (; $date <= $last; $date = $date->addDay()) {
            if ($this->allowsOn($goal, $date)) {
                $dates[] = $date;
            }
        }

        return $dates;
    }

    public function allowsOn(Goal $goal, CarbonImmutable $date): bool
    {
        if (! $goal->covers($date)) {
            return false;
        }

        $version = $goal->versionOn($date);

        return ! $version->is_paused && match ($version->schedule) {
            ScheduleKind::Weekdays => in_array($date->dayOfWeekIso, $version->weekdays, true),
            ScheduleKind::Flexible => true,
            ScheduleKind::None => false,
        };
    }

    /**
     * Quantidade de sessões previstas entre duas datas, semana a semana.
     *
     * Na agenda flexível vale a frequência em vigor no último dia disponível da semana,
     * limitada aos dias disponíveis: uma meta que começa na sexta não exige quatro sessões até domingo.
     */
    public function plannedCount(Goal $goal, CarbonImmutable $from, CarbonImmutable $to): int
    {
        $total = 0;

        foreach (collect($this->plannedDates($goal, $from, $to))->groupBy(fn (CarbonImmutable $date): string => $date->format('o-W')) as $dates) {
            $version = $goal->versionOn($dates->last());
            $total += $version->schedule === ScheduleKind::Flexible
                ? min((int) $version->times_per_week, $dates->count())
                : $dates->count();
        }

        return $total;
    }

    public function isFlexibleOn(Goal $goal, CarbonImmutable $date): bool
    {
        return $goal->versionOn($date)->schedule === ScheduleKind::Flexible;
    }

    public function acceptsActionOn(Goal $goal, CarbonImmutable $date): bool
    {
        return ! in_array($goal->status, [GoalStatus::Archived, GoalStatus::Completed], true) && $this->allowsOn($goal, $date);
    }
}
