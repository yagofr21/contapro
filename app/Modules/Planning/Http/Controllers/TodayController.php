<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Progress\GoalCard;
use App\Modules\Planning\Progress\GoalProgress;
use App\Modules\Planning\Support\GoalPresenter;
use Illuminate\Http\Request;
use Inertia\Response;

class TodayController extends PlanningController
{
    public function __invoke(Request $request, GoalProgress $progress, GoalPresenter $presenter): Response
    {
        $user = $request->user();
        $today = $user->today();
        $tracks = Track::query()->whereBelongsTo($user)->whereNotNull('slot')->with(['cycle', 'priorities'])
            ->whereHas('cycle', fn ($query) => $query->whereIn('year', [$today->year, $today->year + 1]))->orderBy('slot')->get();
        $year = $tracks->contains(fn (Track $track): bool => $track->cycle->year === $today->year) ? $today->year : $today->year + 1;
        $tracks = $tracks->filter(fn (Track $track): bool => $track->cycle->year === $year);
        $goals = $progress->load($user, fn ($query) => $query->whereIn('track_id', $tracks->modelKeys())->whereIn('status', ['active', 'maintenance']));
        $cards = $presenter->cards($user, $goals);
        $reference = $year > $today->year ? $today->setDate($year, 1, 1) : $today;

        return $this->render($user, 'Today', [
            'year' => $year,
            'lanes' => $tracks->map(function (Track $track) use ($goals, $cards, $presenter, $reference): array {
                $own = $goals->where('track_id', $track->id);
                $main = $own->firstWhere('id', $track->priorityGoalIdOn($reference));

                return [
                    'track' => $presenter->track($track),
                    'main' => $main === null ? null : $presenter->card($cards[$main->id]),
                    'others' => $own->reject(fn (Goal $goal): bool => $goal->id === $main?->id)
                        ->map(fn (Goal $goal): GoalCard => $cards[$goal->id])
                        ->filter(fn (GoalCard $card): bool => $card->state !== 'idle')
                        ->map(fn (GoalCard $card): array => $presenter->card($card))->values(),
                    'has_goals' => $own->isNotEmpty(),
                ];
            })->values(),
        ]);
    }
}
