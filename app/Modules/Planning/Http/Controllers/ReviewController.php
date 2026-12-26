<?php

namespace App\Modules\Planning\Http\Controllers;

use App\Models\User;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\ReviewDecision;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Review;
use App\Modules\Planning\Progress\Week;
use App\Modules\Planning\Services\ReviewService;
use App\Modules\Planning\Support\Format;
use App\Modules\Planning\Support\KpiView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class ReviewController extends PlanningController
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function show(Request $request, ?string $week = null): Response
    {
        $user = $request->user();
        $current = $week === null ? ($this->reviews->due($user) ?? new Week($user->today(), $user->today())) : $this->week($user, $week);
        $review = $this->reviews->find($user, $current);
        $closed = $review?->isClosed() === true;
        $rows = collect($closed ? ($review->snapshot ?? []) : $this->reviews->summary($user, $current));
        $corrections = $closed ? $this->reviews->corrections($review, $user) : [];
        $decisions = [];

        if (! $closed) {
            foreach ($this->reviews->goals($user, $current) as $goal) {
                $decisions[$goal->id] = array_merge($this->defaults($goal, $current), $review->decisions[$goal->id] ?? []);
            }
        }

        return $this->render($user, 'Review', [
            'week' => [
                'start' => $current->start->toDateString(),
                'label' => $current->label(),
                'previous' => $current->start->subWeek()->toDateString(),
                'next' => $current->end < $current->today ? $current->start->addWeek()->toDateString() : null,
                'closes_on' => $current->end->toDateString(),
                'can_close' => $current->today >= $current->end,
                'effective_from' => $this->reviews->effectiveFrom($current)->toDateString(),
            ],
            'closed' => $closed,
            'questions' => ReviewService::QUESTIONS,
            'answers' => array_merge(array_fill_keys(array_keys(ReviewService::QUESTIONS), ''), array_map(strval(...), $review->answers ?? [])),
            'decisions' => (object) $decisions,
            'tracks' => $rows->groupBy('track_id')->map(fn ($goals): array => [
                'id' => $goals->first()['track_id'],
                'name' => $goals->first()['track'],
                'color' => $goals->first()['color'],
                'goals' => $goals->sortByDesc('priority')->map(fn (array $goal): array => [
                    'id' => $goal['goal_id'], 'title' => $goal['title'], 'commitment' => $goal['commitment'],
                    'priority' => $goal['priority'], 'paused' => $goal['paused'],
                    'adjust' => $this->adjustment($goal),
                    'kpis' => array_map(fn (array $kpi): array => [
                        'id' => $kpi['id'],
                        'view' => KpiView::fromSummary($kpi)->toArray(),
                        'corrected' => isset($corrections[$kpi['id']]) ? KpiView::fromSummary(['result' => $corrections[$kpi['id']]['now']->toArray()] + $kpi)->headline : null,
                    ], $goal['kpis']),
                ])->values()->all(),
            ])->values()->all(),
            'replacements' => $closed ? [] : Goal::query()->whereBelongsTo($user)->where('status', GoalStatus::Active)->where('ends_on', '>=', $current->end)->orderBy('title')->get(['id', 'title', 'track_id']),
            'history' => Review::query()->whereBelongsTo($user)->whereNotNull('closed_at')->latest('week_start')->limit(12)->get()
                ->map(fn (Review $item): string => $item->week_start->toDateString()),
            'decisionOptions' => array_map(fn (ReviewDecision $case): array => ['value' => $case->value, 'label' => $case->label()], ReviewDecision::cases()),
        ]);
    }

    public function draft(Request $request, string $week): RedirectResponse
    {
        [$current, $answers, $decisions] = $this->input($request, $week);
        $this->reviews->saveDraft($request->user(), $current, $answers, $decisions);

        return back();
    }

    public function close(Request $request, string $week): RedirectResponse
    {
        [$current, $answers, $decisions] = $this->input($request, $week);
        $this->reviews->close($request->user(), $current, $answers, $decisions);

        return to_route('planning.review', $current->start->toDateString())->with('success', 'Revisão fechada. O resumo desta semana está preservado.');
    }

    /** @return array{0: Week, 1: array<string, string>, 2: array<int|string, array<string, mixed>>} */
    private function input(Request $request, string $week): array
    {
        $current = $this->week($request->user(), $week);
        $data = $request->validate([
            'answers' => ['present', 'array:'.implode(',', array_keys(ReviewService::QUESTIONS))],
            'answers.*' => ['nullable', 'string', 'max:2000'],
            'decisions' => ['present', 'array'],
            'decisions.*.decision' => ['required', Rule::enum(ReviewDecision::class)],
            'decisions.*.times_per_week' => ['nullable', 'integer', 'between:1,7'],
            'decisions.*.weekdays' => ['nullable', 'array', 'list'],
            'decisions.*.weekdays.*' => ['integer', 'between:1,7'],
            'decisions.*.replacement' => ['nullable', 'integer'],
            'decisions.*.target' => ['nullable', 'string', 'max:30'],
            'decisions.*.range_min' => ['nullable', 'string', 'max:30'],
            'decisions.*.range_max' => ['nullable', 'string', 'max:30'],
        ], attributes: ['answers.*' => 'resposta', 'decisions.*.times_per_week' => 'vezes por semana', 'decisions.*.weekdays' => 'dias']);
        $own = array_flip($this->reviews->goals($request->user(), $current)->modelKeys());

        return [$current, array_map(strval(...), $data['answers']), array_intersect_key($data['decisions'], $own)];
    }

    private function week(User $user, string $input): Week
    {
        try {
            $date = $this->date($input);
        } catch (ValidationException) {
            abort(404);
        }

        abort_if($date > $user->today(), 404);

        return new Week($date, $user->today());
    }

    /** @return array<string, mixed> */
    private function defaults(Goal $goal, Week $week): array
    {
        $version = $goal->versionOn($week->cutoff());
        $limits = $goal->primaryKpi()->versionOn($week->cutoff());

        return [
            'decision' => 'keep', 'replacement' => null, 'times_per_week' => $version->times_per_week, 'weekdays' => $version->weekdays,
            'target' => Format::input($limits->target), 'range_min' => Format::input($limits->range_min), 'range_max' => Format::input($limits->range_max),
        ];
    }

    /**
     * Campo de ajuste adequado ao indicador principal. Metas vinculadas mudam o alvo na origem.
     *
     * @param  array<string, mixed>  $goal
     */
    private function adjustment(array $goal): ?string
    {
        $method = null;
        foreach ($goal['kpis'] as $kpi) {
            $method = $kpi['primary'] ? KpiMethod::from($kpi['method']) : $method;
        }

        return match ($method) {
            KpiMethod::Occurrences => $goal['schedule']['kind'],
            KpiMethod::Sum, KpiMethod::Baseline => 'target',
            KpiMethod::Range => 'range',
            default => null,
        };
    }
}
