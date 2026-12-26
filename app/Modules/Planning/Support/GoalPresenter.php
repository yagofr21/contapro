<?php

namespace App\Modules\Planning\Support;

use App\Models\User;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\GoalStep;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Progress\GoalCard;
use App\Modules\Planning\Progress\GoalProgress;
use App\Modules\Planning\Progress\ScheduleCalculator;
use App\Modules\Planning\Progress\Week;
use App\Modules\Planning\Services\RecordService;
use Illuminate\Support\Collection;

/**
 * Transforma metas calculadas nos dados que as páginas exibem.
 */
final readonly class GoalPresenter
{
    public function __construct(
        private GoalProgress $progress,
        private ScheduleCalculator $schedule,
        private RecordService $records,
    ) {}

    /**
     * @param  Collection<int, Goal>  $goals
     * @return Collection<int, GoalCard> indexada pelo id da meta
     */
    public function cards(User $user, Collection $goals): Collection
    {
        $week = new Week($user->today(), $user->today());
        $balances = $this->progress->balances($user, $goals, $week);

        return $goals->toBase()->mapWithKeys(fn (Goal $goal): array => [
            $goal->id => GoalCard::make($goal, $this->progress->results($goal, $week, $balances), $week, $this->schedule),
        ]);
    }

    /** @return array<string, mixed> */
    public function card(GoalCard $card): array
    {
        $goal = $card->goal;
        $today = $goal->user->today();
        $stepDate = $this->records->stepDate($goal, $today);

        return [
            'id' => $goal->id,
            'title' => $goal->title,
            'commitment' => $goal->commitment,
            'type' => $goal->typeName(),
            'status' => $goal->status->value,
            'status_label' => $goal->status->isRunning() && $goal->isPausedOn($today->max($goal->starts_on)) ? 'Em pausa' : $goal->status->label(),
            'paused' => $goal->isPausedOn($today->max($goal->starts_on)),
            'starts_on' => $goal->starts_on->toDateString(),
            'ends_on' => $goal->ends_on->toDateString(),
            'state' => $card->state,
            'hint' => $card->hint,
            'can_complete' => $card->canComplete && $card->state !== 'done',
            'milestone' => $card->state === 'milestone' ? $card->milestone?->only(['id', 'title']) : null,
            'trail' => $card->trail,
            'primary' => $card->primaryView()->toArray(),
            'recorders' => $card->state === 'idle' ? [] : $goal->kpis->filter(fn (Kpi $kpi): bool => $kpi->method->acceptsMeasurements())
                ->map(fn (Kpi $kpi): array => [
                    'id' => $kpi->id,
                    'label' => $kpi->recordLabel(),
                    'highlight' => $card->state === 'measure' && $kpi->is_primary && ! $card->canComplete,
                    'is_sum' => $kpi->method === KpiMethod::Sum,
                    'adds_up' => $kpi->method === KpiMethod::Sum || $kpi->day_aggregation === 'sum',
                    'unit' => $kpi->currency ?? $kpi->unit_label,
                ])->values()->all(),
            'steps' => $goal->steps->map(fn (GoalStep $step): array => [
                'id' => $step->id,
                'title' => $step->title,
                'done' => $step->checks->contains(fn ($check): bool => $check->checked_on->equalTo($stepDate)),
            ])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function track(Track $track): array
    {
        return $track->only(['id', 'name', 'color']) + ['year' => $track->cycle->year, 'active' => $track->isActive()];
    }
}
