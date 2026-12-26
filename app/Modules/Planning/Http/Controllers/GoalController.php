<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Models\User;
use App\Modules\Finance\Models\FinancialGoal;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Http\Requests\GoalRequest;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\GoalType;
use App\Modules\Planning\Models\InboxItem;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\Measurement;
use App\Modules\Planning\Models\Milestone;
use App\Modules\Planning\Models\Occurrence;
use App\Modules\Planning\Models\Preference;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Progress\ChartSeries;
use App\Modules\Planning\Services\GoalService;
use App\Modules\Planning\Services\TrackService;
use App\Modules\Planning\Support\Format;
use App\Modules\Planning\Support\GoalPresenter;
use App\Modules\Planning\Support\KpiOptions;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class GoalController extends PlanningController
{
    public function create(Request $request, GoalPresenter $presenter): Response
    {
        $user = $request->user();
        Preference::for($user);
        $tracks = Track::query()->whereBelongsTo($user)->whereNotNull('slot')->with('cycle')
            ->withCount(['goals as active_goals' => fn ($query) => $query->where('status', GoalStatus::Active)])
            ->whereHas('cycle', fn ($query) => $query->where('year', '>=', $user->today()->year))
            ->orderBy('cycle_id')->orderBy('slot')->get();

        return $this->render($user, 'Goals/Create', [
            'tracks' => $tracks->map(fn (Track $track): array => $presenter->track($track) + ['active_goals' => (int) $track->getAttribute('active_goals')]),
            'types' => GoalType::query()->whereBelongsTo($user)->where('is_active', true)->orderBy('id')->get(['id', 'name', 'description', 'fields', 'kpi_templates']),
            'trackId' => $tracks->firstWhere('id', $request->integer('trilha'))?->id,
            'idea' => InboxItem::query()->whereBelongsTo($user)->whereNull('goal_id')->find($request->integer('ideia'), ['id', 'body']),
            'financialGoals' => $user->financialGoals()->orderBy('name')->get()->map(fn (FinancialGoal $goal): array => [
                'id' => $goal->id, 'name' => $goal->name, 'currency' => $goal->currency->value,
            ]),
            'options' => KpiOptions::all(),
        ]);
    }

    public function store(GoalRequest $request, GoalService $goals): RedirectResponse
    {
        $user = $request->user();
        $track = Track::query()->whereBelongsTo($user)->with('cycle')->findOrFail($request->integer('track_id'));
        $type = GoalType::query()->whereBelongsTo($user)->findOrFail($request->integer('type_id'));
        $goal = $goals->create($track, $type, $request->goalData());

        return to_route('planning.goals.show', $goal->id)->with('success', 'Meta criada.');
    }

    public function show(Request $request, int $goal, GoalPresenter $presenter, ChartSeries $charts): Response
    {
        $user = $request->user();
        $model = $this->findGoal($user, $goal);
        $today = $user->today();
        $reference = $today->max($model->starts_on);
        $card = $presenter->cards($user, collect([$model]))->firstOrFail();
        $version = $model->versionOn($reference);
        $limits = $card->primary->versionOn($reference);
        $method = $card->primary->method;

        return $this->render($user, 'Goals/Show', [
            'track' => $presenter->track($model->track->load('cycle')),
            'goal' => $presenter->card($card),
            'isPriority' => $model->track->priorityGoalIdOn($reference) === $model->id,
            'method' => $method->value,
            'canCompletePast' => $model->status->isRunning() && $version->schedule !== ScheduleKind::None
                && in_array($method, [KpiMethod::Occurrences, KpiMethod::Sum, KpiMethod::FinancialBalance], true),
            'kpis' => $model->kpis->map(fn (Kpi $kpi): array => [
                'id' => $kpi->id,
                'role' => $kpi->role->value,
                'method' => $kpi->method->value,
                'period' => mb_strtolower($kpi->period->label()),
                'pinned' => $kpi->is_pinned,
                'financial_goal_id' => $kpi->financial_goal_id,
                'view' => $card->kpis[$kpi->id]->toArray(),
                'chart' => $charts->for($model, $kpi, $today),
            ])->values(),
            'milestones' => $model->milestones->map(fn (Milestone $item): array => [
                'id' => $item->id, 'title' => $item->title, 'weight' => Format::number($item->weight),
                'due_on' => $item->due_on?->toDateString(), 'completed_on' => $item->completed_on?->toDateString(),
            ])->values(),
            'occurrences' => $model->occurrences->whereNotNull('completed_at')->sortByDesc('occurs_on')->take(60)
                ->map(fn (Occurrence $item): string => $item->occurs_on->toDateString())->values(),
            'measurements' => $model->kpis->toBase()->flatMap(fn (Kpi $kpi) => $kpi->measurements)
                ->sortByDesc(fn (Measurement $item): string => $item->measured_on->toDateString().sprintf('%012d', $item->id))->take(100)
                ->map(fn (Measurement $item): array => [
                    'id' => $item->id, 'kpi' => $item->kpi->name, 'display' => Format::value($item->value, $item->kpi), 'input' => Format::input($item->value),
                    'date' => $item->measured_on->toDateString(), 'note' => $item->note, 'voided' => $item->voided_at !== null,
                ])->values(),
            'settings' => [
                'schedule' => $version->schedule->value,
                'weekdays' => $version->weekdays,
                'times_per_week' => $version->times_per_week,
                'target' => Format::input($limits->target),
                'initial' => Format::input($limits->initial),
                'range_min' => Format::input($limits->range_min),
                'range_max' => Format::input($limits->range_max),
                'distribution' => $limits->distribution->value,
            ],
            'options' => KpiOptions::all(),
        ]);
    }

    public function update(Request $request, int $goal): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:120'], 'commitment' => ['required', 'string', 'max:255']], attributes: ['title' => 'título', 'commitment' => 'compromisso']);
        $this->findGoal($request->user(), $goal)->update($data);

        return back()->with('success', 'Textos atualizados.');
    }

    public function schedule(Request $request, int $goal, GoalService $goals): RedirectResponse
    {
        $data = $request->validate([
            'schedule' => ['required', Rule::enum(ScheduleKind::class)],
            'weekdays' => ['present', 'array', 'list'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'times_per_week' => ['nullable', 'integer', 'between:1,7'],
            'effective' => ['required', 'in:now,next'],
        ], attributes: ['times_per_week' => 'vezes por semana']);
        $model = $this->findGoal($request->user(), $goal);
        $kind = ScheduleKind::from($data['schedule']);
        $from = $this->effectiveDate($request->user(), $model, $goals, $data['effective']);
        $goals->changeSchedule(
            $model,
            $kind,
            $kind === ScheduleKind::Weekdays ? array_values(array_unique(array_map(intval(...), $data['weekdays']))) : [],
            $kind === ScheduleKind::Flexible ? (int) ($data['times_per_week'] ?? 0) : null,
            $from,
        );

        return back()->with('success', 'Agenda nova a partir de '.Format::date($from).'.');
    }

    public function limits(Request $request, int $goal, GoalService $goals): RedirectResponse
    {
        $data = $request->validate(['distribution' => ['required', 'in:none,linear,monthly'], 'effective' => ['required', 'in:now,next']]);
        $model = $this->findGoal($request->user(), $goal);
        $kpi = $model->primaryKpi();
        $values = ['distribution' => $data['distribution']];
        $fields = match ($kpi->method) {
            KpiMethod::Sum => ['target'],
            KpiMethod::Baseline => ['initial', 'target'],
            KpiMethod::Range => ['range_min', 'range_max'],
            default => [],
        };
        foreach ($fields as $field) {
            $values[$field] = $this->decimal($request->input($field), $field);
        }
        $from = $this->effectiveDate($request->user(), $model, $goals, $data['effective']);
        $goals->changeTarget($kpi, $values, $from);

        return back()->with('success', 'Alvo novo a partir de '.Format::date($from).'.');
    }

    public function pause(Request $request, int $goal, GoalService $goals): RedirectResponse
    {
        $paused = (bool) $request->validate(['paused' => ['required', 'boolean']])['paused'];
        $model = $this->findGoal($request->user(), $goal);
        $from = $goals->firstOpenDate($model, $request->user()->today());
        $goals->setPaused($model, $paused, $from);

        return back()->with('success', ($paused ? 'Pausa' : 'Retomada').' a partir de '.Format::date($from).'.');
    }

    public function status(Request $request, int $goal, GoalService $goals): RedirectResponse
    {
        $status = GoalStatus::from($request->validate(['status' => ['required', Rule::enum(GoalStatus::class)]])['status']);
        $goals->setStatus($this->findGoal($request->user(), $goal), $status, $request->user()->today());

        return back()->with('success', 'Situação alterada para “'.$status->label().'”. O histórico foi mantido.');
    }

    public function prioritize(Request $request, int $goal, TrackService $tracks): RedirectResponse
    {
        $model = $this->findGoal($request->user(), $goal);
        $tracks->setPriority($model->track, $model->id, $request->user()->today()->max($model->starts_on));

        return back()->with('success', 'Prioridade da trilha definida.');
    }

    private function effectiveDate(User $user, Goal $goal, GoalService $goals, string $effective): CarbonImmutable
    {
        return $effective === 'now' ? $user->today()->max($goal->starts_on) : $goals->nextWeek($goal, $user->today());
    }
}
