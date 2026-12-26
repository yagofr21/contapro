<?php

namespace App\Modules\Planning\Services;

use App\Models\User;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\ReviewDecision;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\Preference;
use App\Modules\Planning\Models\Review;
use App\Modules\Planning\Progress\GoalProgress;
use App\Modules\Planning\Progress\KpiResult;
use App\Modules\Planning\Progress\Week;
use App\Modules\Planning\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewService
{
    public const array QUESTIONS = [
        'worked' => 'O que funcionou?',
        'hindered' => 'O que dificultou?',
        'next_step' => 'Qual será o menor próximo passo?',
    ];

    public function __construct(
        private readonly GoalProgress $progress,
        private readonly GoalService $goals,
        private readonly TrackService $tracks,
    ) {}

    /** @return Collection<int, Goal> metas cuja vigência toca a semana, inclusive na virada do ano */
    public function goals(User $user, Week $week): Collection
    {
        return $this->progress->load($user, fn ($query) => $query
            ->where('starts_on', '<=', $week->end)
            ->where('ends_on', '>=', $week->start)
            ->where('status', '!=', GoalStatus::Archived));
    }

    /**
     * Resumo calculado agora. Fechar a revisão congela exatamente este conteúdo.
     *
     * @return list<array<string, mixed>>
     */
    public function summary(User $user, Week $week): array
    {
        $rows = [];

        $goals = $this->goals($user, $week);
        $balances = $this->progress->balances($user, $goals, $week);

        foreach ($goals as $goal) {
            $results = $this->progress->results($goal, $week, $balances);
            $version = $goal->versionOn($week->cutoff());
            $rows[] = [
                'goal_id' => $goal->id,
                'title' => $goal->title,
                'commitment' => $goal->commitment,
                'track_id' => $goal->track_id,
                'track' => $goal->track->name,
                'color' => $goal->track->color,
                'status' => $goal->status->value,
                'paused' => $goal->isPausedOn($week->cutoff()),
                'priority' => $goal->track->priorityGoalIdOn($week->cutoff()) === $goal->id,
                'schedule' => $version->only(['weekdays', 'times_per_week']) + ['kind' => $version->schedule->value],
                'kpis' => $goal->kpis->map(fn (Kpi $kpi): array => [
                    'id' => $kpi->id,
                    'name' => $kpi->name,
                    'primary' => $kpi->is_primary,
                    'method' => $kpi->method->value,
                    'unit' => $kpi->unit->value,
                    'unit_label' => $kpi->unit_label,
                    'currency' => $kpi->currency,
                    'result' => $results[$kpi->id]->toArray(),
                ])->values()->all(),
            ];
        }

        return $rows;
    }

    public function find(User $user, Week $week): ?Review
    {
        return Review::query()->whereBelongsTo($user)->where('week_start', $week->start)->first();
    }

    /**
     * @param  array<string, string>  $answers
     * @param  array<int|string, array<string, mixed>>  $decisions
     */
    public function saveDraft(User $user, Week $week, array $answers, array $decisions): Review
    {
        return DB::transaction(function () use ($user, $week, $answers, $decisions): Review {
            $review = Review::query()->createOrFirst(['user_id' => $user->id, 'week_start' => $week->start], ['answers' => [], 'decisions' => []]);
            $locked = Review::query()->lockForUpdate()->findOrFail($review->id);

            if (! $locked->isClosed()) {
                $locked->update(['answers' => $answers, 'decisions' => $decisions]);
            }

            return $locked;
        }, 3);
    }

    /**
     * Congela o resultado e aplica as decisões à próxima semana. Fechar de novo não repete nada.
     *
     * @param  array<string, string>  $answers
     * @param  array<int|string, array<string, mixed>>  $decisions
     */
    public function close(User $user, Week $week, array $answers, array $decisions): Review
    {
        if ($week->today < $week->end) {
            throw ValidationException::withMessages(['close' => 'Esta semana pode ser fechada a partir de domingo, '.$week->end->format('d/m').'. O rascunho fica salvo.']);
        }

        return DB::transaction(function () use ($user, $week, $answers, $decisions): Review {
            $review = $this->saveDraft($user, $week, $answers, $decisions);

            if ($review->isClosed()) {
                return $review;
            }

            $review->update(['snapshot' => $this->summary($user, $week), 'closed_at' => now()]);
            $this->applyDecisions($user, $week, $decisions);

            return $review;
        }, 3);
    }

    /** Data em que as decisões passam a valer. */
    public function effectiveFrom(Week $week): CarbonImmutable
    {
        $next = $week->start->addWeek();

        return $week->today <= $next ? $next : $week->today->startOfWeek(CarbonImmutable::MONDAY)->addWeek();
    }

    /**
     * Indicadores cujo valor mudou depois do fechamento. O resumo salvo não é alterado.
     *
     * @return array<int, array{before: KpiResult, now: KpiResult}>
     */
    public function corrections(Review $review, User $user): array
    {
        // Mesma data de corte do fechamento: a passagem do tempo não conta como correção.
        $closedOn = CarbonImmutable::parse($review->closed_at?->setTimezone($user->localTimezone())->toDateString());
        $current = collect($this->summary($user, new Week($review->week_start, $closedOn)))
            ->flatMap(fn (array $goal): array => $goal['kpis'])->keyBy('id');
        $changes = [];

        foreach (collect($review->snapshot ?? [])->flatMap(fn (array $goal): array => $goal['kpis']) as $kpi) {
            $now = $current->get($kpi['id']);
            // Fonte perdida ou alvo alterado na origem não são correções do que foi observado na semana.
            $fromSource = $kpi['result']['source'] !== null;
            if ($fromSource && ($kpi['method'] !== KpiMethod::FinancialBalance->value || ($now['result']['value'] ?? null) === null)) {
                continue;
            }

            if ($now !== null && $now['result']['value'] !== $kpi['result']['value']) {
                $changes[$kpi['id']] = ['before' => KpiResult::fromArray($kpi['result']), 'now' => KpiResult::fromArray($now['result'])];
            }
        }

        return $changes;
    }

    /** Semana que aguarda revisão segundo o dia e a hora escolhidos, ou nulo se já foi fechada. */
    public function due(User $user): ?Week
    {
        $preference = Preference::for($user);
        $now = $user->localNow();
        $today = $user->today();
        $lastMonday = $today->startOfWeek(CarbonImmutable::MONDAY);
        $reached = $now->format('H:i') >= $preference->review_time;

        $start = $preference->review_day === 'monday'
            ? ($today->isMonday() && ! $reached ? $lastMonday->subWeeks(2) : $lastMonday->subWeek())
            : ($today->isSunday() && $reached ? $lastMonday : $lastMonday->subWeek());
        $week = new Week($start, $today);

        $hasGoals = Goal::query()->whereBelongsTo($user)->where('status', '!=', GoalStatus::Archived)
            ->where('starts_on', '<=', $week->end)->where('ends_on', '>=', $week->start)
            ->where('created_at', '<', $week->end->addDay()->shiftTimezone($user->localTimezone())->setTimezone(config('app.timezone')))->exists();

        return $hasGoals && $this->find($user, $week)?->isClosed() !== true ? $week : null;
    }

    /** @param array<int|string, array<string, mixed>> $decisions */
    private function applyDecisions(User $user, Week $week, array $decisions): void
    {
        $from = $this->effectiveFrom($week);

        foreach ($this->goals($user, $week) as $goal) {
            $input = $decisions[$goal->id] ?? [];
            $decision = ReviewDecision::tryFrom($input['decision'] ?? 'keep') ?? ReviewDecision::Keep;

            if ($decision === ReviewDecision::Keep || $goal->ends_on < $from) {
                continue;
            }

            match ($decision) {
                ReviewDecision::Pause => $this->goals->setPaused($goal, true, $from),
                ReviewDecision::Replace => $this->tracks->setPriority($goal->track, (int) ($input['replacement'] ?? 0), $from),
                ReviewDecision::Adjust => $this->adjust($goal, $input, $from),
            };
        }
    }

    /** @param array<string, mixed> $input */
    private function adjust(Goal $goal, array $input, CarbonImmutable $from): void
    {
        $version = $goal->versionOn($from);
        $kpi = $goal->primaryKpi();

        // O alvo de uma meta vinculada só muda na meta financeira original.
        if ($kpi->method === KpiMethod::FinancialBalance) {
            return;
        }

        if ($kpi->method === KpiMethod::Occurrences) {
            $weekdays = array_values(array_map(intval(...), $input['weekdays'] ?? $version->weekdays));
            $times = (int) ($input['times_per_week'] ?? $version->times_per_week);
            $this->goals->changeSchedule($goal, $version->schedule, $weekdays, $version->schedule === ScheduleKind::Flexible ? $times : null, $from);

            return;
        }

        $values = [];
        foreach (['target', 'range_min', 'range_max'] as $field) {
            if (($input[$field] ?? '') !== '') {
                try {
                    $values[$field] = Decimal::parse((string) $input[$field]);
                } catch (\InvalidArgumentException $exception) {
                    throw ValidationException::withMessages(['decisions.'.$goal->id => $exception->getMessage()]);
                }
            }
        }

        if ($values !== []) {
            $this->goals->changeTarget($kpi, $values, $from);
        }
    }
}
