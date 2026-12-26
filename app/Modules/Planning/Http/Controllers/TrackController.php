<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Models\User;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Models\Cycle;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\Preference;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Progress\GoalCard;
use App\Modules\Planning\Progress\GoalProgress;
use App\Modules\Planning\Services\ReviewService;
use App\Modules\Planning\Services\TrackService;
use App\Modules\Planning\Support\GoalPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class TrackController extends PlanningController
{
    public function index(Request $request, GoalProgress $progress, GoalPresenter $presenter, ReviewService $reviews): Response
    {
        $user = $request->user();
        $today = $user->today();
        $years = $this->years($user);
        $year = $request->integer('ano');
        if (! in_array($year, $years, true)) {
            $hasCurrent = Track::query()->whereBelongsTo($user)->whereNotNull('slot')->whereHas('cycle', fn ($query) => $query->where('year', $today->year))->exists();
            $year = $today->month === 12 && ! $hasCurrent ? $today->year + 1 : $today->year;
        }

        $tracks = Track::query()->whereBelongsTo($user)->with(['cycle', 'priorities'])
            ->whereHas('cycle', fn ($query) => $query->where('year', $year))->orderBy('slot')->orderByDesc('archived_at')->get();
        $active = $tracks->whereNotNull('slot')->values();
        $goals = $progress->load($user, fn ($query) => $query->whereIn('track_id', $active->modelKeys())->whereIn('status', ['active', 'maintenance']));
        $all = $presenter->cards($user, $goals);
        $reference = $year > $today->year ? $today->setDate($year, 1, 1) : $today;

        return $this->render($user, 'Tracks/Index', [
            'year' => $year,
            'years' => $years,
            'sections' => $active->map(function (Track $track) use ($all, $presenter, $reference): array {
                $cards = $all->filter(fn (GoalCard $card): bool => $card->goal->track_id === $track->id);
                $main = $cards->get($track->priorityGoalIdOn($reference));

                return [
                    'track' => $presenter->track($track),
                    'main' => $main === null ? null : $presenter->card($main),
                    'active' => $cards->filter(fn (GoalCard $card): bool => $card->goal->status === GoalStatus::Active)->count(),
                    'pending' => $cards->sum('pending'),
                    'pinned' => $cards->flatMap(fn (GoalCard $card) => $card->goal->kpis->where('is_pinned', true)
                        ->map(fn (Kpi $kpi): array => ['id' => $kpi->id, 'goal' => $card->goal->title, 'view' => $card->kpis[$kpi->id]->toArray()])->all())->values()->all(),
                ];
            })->all(),
            'archived' => $tracks->whereNull('slot')->map(fn (Track $track): array => $presenter->track($track))->values(),
            'colors' => TrackService::COLORS,
            'suggestions' => array_diff_key(TrackService::SUGGESTIONS, array_flip($tracks->pluck('name')->all())),
            'canCopy' => Track::query()->whereBelongsTo($user)->whereNotNull('slot')->whereHas('cycle', fn ($query) => $query->where('year', $year - 1))->exists(),
            'nextReview' => $reviews->due($user) === null ? $this->nextReview($user) : null,
        ]);
    }

    public function show(Request $request, int $track, GoalProgress $progress, GoalPresenter $presenter): Response
    {
        $user = $request->user();
        $model = $this->track($user, $track);
        $today = $user->today();
        $reference = $model->cycle->year > $today->year ? $today->setDate($model->cycle->year, 1, 1) : $today;
        $cards = $presenter->cards($user, $progress->load($user, fn ($query) => $query->where('track_id', $model->id)));

        return $this->render($user, 'Tracks/Show', [
            'track' => $presenter->track($model),
            'priorityId' => $model->priorityGoalIdOn($reference),
            'goals' => $cards->map(fn (GoalCard $card): array => $presenter->card($card))->values(),
            'statuses' => array_map(fn (GoalStatus $status): array => ['value' => $status->value, 'label' => $status->label()], GoalStatus::cases()),
        ]);
    }

    public function store(Request $request, TrackService $tracks): RedirectResponse
    {
        $data = $request->validate($this->rules() + ['year' => ['required', 'integer', Rule::in($this->years($request->user()))]], attributes: ['name' => 'nome']);
        $tracks->create($request->user(), (int) $data['year'], $data['name'], $data['color']);

        return back()->with('success', 'Trilha criada.');
    }

    public function copy(Request $request, TrackService $tracks): RedirectResponse
    {
        $data = $request->validate(['year' => ['required', 'integer', Rule::in($this->years($request->user()))]]);
        $count = $tracks->copyFromPreviousYear($request->user(), (int) $data['year']);

        return back()->with('success', $count === 1 ? '1 trilha trazida.' : $count.' trilhas trazidas.');
    }

    public function update(Request $request, int $track): RedirectResponse
    {
        $this->track($request->user(), $track)->update($request->validate($this->rules(), attributes: ['name' => 'nome']));

        return back()->with('success', 'Trilha atualizada.');
    }

    public function move(Request $request, int $track, TrackService $tracks): RedirectResponse
    {
        $data = $request->validate(['direction' => ['required', 'integer', 'in:-1,1']]);
        $tracks->move($this->track($request->user(), $track), (int) $data['direction']);

        return back();
    }

    public function archive(Request $request, int $track, TrackService $tracks): RedirectResponse
    {
        $tracks->archive($this->track($request->user(), $track));

        return back()->with('success', 'Trilha arquivada. As metas e o histórico foram mantidos.');
    }

    public function activate(Request $request, int $track, TrackService $tracks): RedirectResponse
    {
        $tracks->activate($this->track($request->user(), $track));

        return back()->with('success', 'Trilha reativada.');
    }

    private function track(User $user, int $id): Track
    {
        $track = Track::query()->whereBelongsTo($user)->with(['cycle', 'priorities'])->findOrFail($id);
        $this->authorize('manage', $track);

        return $track;
    }

    /** @return array<string, list<mixed>> */
    private function rules(): array
    {
        return ['name' => ['required', 'string', 'max:60'], 'color' => ['required', Rule::in(array_keys(TrackService::COLORS))]];
    }

    /** @return list<int> */
    private function years(User $user): array
    {
        $current = $user->today()->year;

        return Cycle::query()->whereBelongsTo($user)->pluck('year')->push($current, $current + 1)->unique()->sort()->values()->all();
    }

    private function nextReview(User $user): string
    {
        $preference = Preference::for($user);
        $today = $user->today();
        $sunday = $preference->review_day === 'sunday';
        $date = $today->startOfWeek(CarbonImmutable::MONDAY)->addDays($sunday ? 6 : 0);
        if ($date < $today || ($date->equalTo($today) && $user->localNow()->format('H:i') >= $preference->review_time)) {
            $date = $date->addWeek();
        }

        return ($sunday ? 'domingo' : 'segunda').', '.$date->format('d/m').' às '.$preference->review_time;
    }
}
