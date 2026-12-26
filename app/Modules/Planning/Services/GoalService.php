<?php

namespace App\Modules\Planning\Services;

use App\Modules\Finance\Models\FinancialGoal;
use App\Modules\Planning\Enums\Distribution;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Enums\InboxStatus;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\KpiPeriod;
use App\Modules\Planning\Enums\KpiUnit;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\GoalType;
use App\Modules\Planning\Models\GoalVersion;
use App\Modules\Planning\Models\InboxItem;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\KpiVersion;
use App\Modules\Planning\Models\Review;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class GoalService
{
    public function __construct(private readonly TrackService $tracks) {}

    public function create(Track $track, GoalType $type, GoalData $data): Goal
    {
        $kpis = $this->linkFinancialGoal($track, $data->kpis);
        $this->assertCreatable($track, $type, $data, $kpis);

        return DB::transaction(function () use ($track, $type, $data, $kpis): Goal {
            // A chave do formulário torna o reenvio inofensivo, mesmo em paralelo.
            $goal = Goal::query()->createOrFirst(
                ['user_id' => $track->user_id, 'client_key' => $data->clientKey],
                [
                    'track_id' => $track->id,
                    'goal_type_id' => $type->id,
                    'type_snapshot' => $type->only(['name', 'description', 'fields', 'kpi_templates', 'version']),
                    'title' => $data->title,
                    'commitment' => $data->commitment,
                    'status' => GoalStatus::Active,
                    'starts_on' => $data->startsOn,
                    'ends_on' => $data->endsOn,
                ],
            );

            if (! $goal->wasRecentlyCreated) {
                return $goal;
            }

            $goal->versions()->create([
                'effective_from' => $data->startsOn,
                'schedule' => $data->schedule,
                'weekdays' => $data->weekdays,
                'times_per_week' => $data->timesPerWeek,
            ]);

            foreach ($kpis as $position => $kpi) {
                $goal->kpis()->create([
                    ...collect($kpi)->only(['name', 'role', 'method', 'unit', 'unit_label', 'currency', 'period', 'aggregation', 'day_aggregation', 'is_primary', 'financial_goal_id'])->all(),
                    'position' => $position,
                ])->versions()->create([
                    'effective_from' => $data->startsOn,
                    ...$this->targets($kpi, $data->startsOn, $data->endsOn),
                ]);
            }

            foreach ($data->steps as $position => $title) {
                $goal->steps()->create(['title' => $title, 'position' => $position]);
            }

            foreach ($data->milestones as $position => $milestone) {
                $goal->milestones()->create($milestone + ['position' => $position]);
            }

            if ($data->makePriority) {
                $this->tracks->setPriority($track, $goal->id, $data->startsOn);
            }

            if ($data->inboxItemId !== null) {
                InboxItem::query()->where('user_id', $track->user_id)->whereKey($data->inboxItemId)
                    ->update(['status' => InboxStatus::Converted, 'goal_id' => $goal->id]);
            }

            return $goal;
        }, 3);
    }

    /** @param list<int> $weekdays */
    public function changeSchedule(Goal $goal, ScheduleKind $schedule, array $weekdays, ?int $timesPerWeek, CarbonImmutable $from): void
    {
        $this->assertSchedule($schedule, $weekdays, $timesPerWeek);

        if ($goal->primaryKpi()->method === KpiMethod::Range && $schedule !== ScheduleKind::Weekdays) {
            throw ValidationException::withMessages(['schedule' => 'Metas de faixa precisam de dias definidos.']);
        }

        if ($goal->primaryKpi()->method === KpiMethod::Occurrences && $schedule === ScheduleKind::None) {
            throw ValidationException::withMessages(['schedule' => 'Metas de frequência precisam de uma agenda.']);
        }

        $this->writeVersion($goal, $from, ['schedule' => $schedule, 'weekdays' => $weekdays, 'times_per_week' => $timesPerWeek]);
    }

    public function setPaused(Goal $goal, bool $paused, CarbonImmutable $from): void
    {
        $from = $from->max($goal->starts_on);

        DB::transaction(function () use ($goal, $paused, $from): void {
            $this->writeVersion($goal, $from, ['is_paused' => $paused]);
            $future = $goal->versions->where('effective_from', '>', $from)->modelKeys();
            if ($future !== []) {
                GoalVersion::query()->whereKey($future)->update(['is_paused' => $paused]);
                $goal->load('versions');
            }
        }, 3);
    }

    /** @param array<string, mixed> $values target, initial, range_min, range_max, distribution ou monthly_plan */
    public function changeTarget(Kpi $kpi, array $values, CarbonImmutable $from): void
    {
        if ($kpi->method === KpiMethod::FinancialBalance) {
            throw ValidationException::withMessages(['kpis' => 'O alvo vem da meta financeira. Altere-o em Metas, no Planejamento.']);
        }

        $goal = $kpi->goal;
        $from = $from->max($goal->starts_on);
        $this->assertWeekIsOpen($goal, $from);

        DB::transaction(function () use ($kpi, $goal, $values, $from): void {
            Kpi::query()->lockForUpdate()->findOrFail($kpi->id);
            $current = $kpi->load('versions')->versionOn($from);
            $merged = array_merge($kpi->only(['method', 'name', 'is_primary']), $current->only(['target', 'initial', 'range_min', 'range_max', 'monthly_plan']), ['distribution' => $current->distribution->value], $values);
            $merged['method'] = $kpi->method->value;
            KpiVersion::query()->updateOrCreate(['kpi_id' => $kpi->id, 'effective_from' => $from], $this->targets($merged, $goal->starts_on, $goal->ends_on));
        }, 3);
        $kpi->load('versions');
    }

    public function setStatus(Goal $goal, GoalStatus $status, CarbonImmutable $today): void
    {
        $wasRunning = $goal->status->isRunning();

        DB::transaction(function () use ($goal, $status, $today, $wasRunning): void {
            Goal::query()->whereKey($goal->id)->update(['status' => $status]);
            $goal->setAttribute('status', $status)->syncOriginalAttribute('status');

            // Meta encerrada para de gerar dias previstos amanhã; reaberta, volta a gerar.
            if ($wasRunning && ! $status->isRunning() && $today < $goal->ends_on) {
                $this->setPaused($goal, true, $today->addDay());
            } elseif (! $wasRunning && $status->isRunning()) {
                $this->setPaused($goal, false, $this->firstOpenDate($goal, $today));
            }

            // Fora de foco, a meta deixa de ser prioridade daqui em diante; o histórico permanece.
            $track = $goal->track->load('priorities');
            $from = $today->max($goal->starts_on);
            if ($status !== GoalStatus::Active && $track->priorityGoalIdOn($from) === $goal->id) {
                $this->tracks->setPriority($track, null, $from);
            }
        }, 3);
    }

    /** Hoje, ou a próxima segunda quando a revisão desta semana já foi fechada. */
    public function firstOpenDate(Goal $goal, CarbonImmutable $today): CarbonImmutable
    {
        $monday = $today->startOfWeek(CarbonImmutable::MONDAY);
        $closed = Review::query()->where('user_id', $goal->user_id)->whereNotNull('closed_at')->where('week_start', $monday)->exists();

        return ($closed ? $monday->addWeek() : $today)->max($goal->starts_on);
    }

    /** Segunda-feira seguinte, ou o início da meta quando ela ainda não começou. */
    public function nextWeek(Goal $goal, CarbonImmutable $today): CarbonImmutable
    {
        return $today->startOfWeek(CarbonImmutable::MONDAY)->addWeek()->max($goal->starts_on);
    }

    /** @param array<string, mixed> $changes */
    private function writeVersion(Goal $goal, CarbonImmutable $from, array $changes): void
    {
        $from = $from->max($goal->starts_on);
        $this->assertWeekIsOpen($goal, $from);

        DB::transaction(function () use ($goal, $from, $changes): void {
            Goal::query()->lockForUpdate()->findOrFail($goal->id);
            $current = $goal->load('versions')->versionOn($from);
            GoalVersion::query()->updateOrCreate(
                ['goal_id' => $goal->id, 'effective_from' => $from],
                $changes + $current->only(['schedule', 'weekdays', 'times_per_week', 'is_paused']),
            );
        }, 3);
        $goal->load('versions');
    }

    private function assertWeekIsOpen(Goal $goal, CarbonImmutable $from): void
    {
        $closed = Review::query()->where('user_id', $goal->user_id)->whereNotNull('closed_at')
            ->where('week_start', '>=', $from->startOfWeek(CarbonImmutable::MONDAY))->exists();

        if ($closed) {
            throw ValidationException::withMessages(['effective' => 'Essa semana já tem revisão fechada. Aplique a mudança a partir da próxima.']);
        }
    }

    /**
     * Troca o registro manual pelo saldo da meta financeira escolhida, que precisa ser da mesma pessoa.
     *
     * @param  list<array<string, mixed>>  $kpis
     * @return list<array<string, mixed>>
     */
    private function linkFinancialGoal(Track $track, array $kpis): array
    {
        $primary = collect($kpis)->firstWhere('is_primary', true);
        $id = $primary['financial_goal_id'] ?? null;

        if ($id === null) {
            if (collect($kpis)->contains(fn (array $kpi): bool => ($kpi['financial_goal_id'] ?? null) !== null || $kpi['method'] === KpiMethod::FinancialBalance->value)) {
                throw ValidationException::withMessages(['financial_goal_id' => 'Só o indicador principal pode usar uma meta financeira.']);
            }

            return $kpis;
        }

        $source = FinancialGoal::query()->where('user_id', $track->user_id)->find($id);

        if ($source === null || $primary['method'] !== KpiMethod::Sum->value || $primary['unit'] !== KpiUnit::Currency->value) {
            throw ValidationException::withMessages(['financial_goal_id' => 'Escolha uma das suas metas financeiras para um indicador em dinheiro.']);
        }

        return array_map(function (array $kpi) use ($source): array {
            if ($kpi['is_primary']) {
                return ['method' => KpiMethod::FinancialBalance->value, 'currency' => $source->currency->value, 'period' => KpiPeriod::Goal->value, 'target' => null, 'distribution' => Distribution::None->value] + $kpi;
            }

            return $kpi['method'] === KpiMethod::RemainingPerMonth->value ? ['currency' => $source->currency->value] + $kpi : $kpi;
        }, $kpis);
    }

    /** @param list<array<string, mixed>> $kpis */
    private function assertCreatable(Track $track, GoalType $type, GoalData $data, array $kpis): void
    {
        if ($type->user_id !== $track->user_id || ! $track->isActive()) {
            throw ValidationException::withMessages(['track' => 'Escolha uma trilha ativa.']);
        }

        if (! $type->is_active) {
            throw ValidationException::withMessages(['type' => 'Este tipo está desativado para novos cadastros.']);
        }

        $year = $track->cycle->year;
        if ($data->endsOn < $data->startsOn || $data->startsOn->year !== $year || $data->endsOn->year !== $year) {
            throw ValidationException::withMessages(['ends_on' => 'O período precisa ficar dentro de '.$year.' e terminar depois do início.']);
        }

        TypeCatalog::assertTemplates($kpis);
        $primary = collect($kpis)->firstOrFail('is_primary', true);
        $method = KpiMethod::from($primary['method']);

        if ($method === KpiMethod::Milestones && $data->milestones === []) {
            throw ValidationException::withMessages(['milestones' => 'Adicione ao menos uma etapa.']);
        }

        if ($method === KpiMethod::Range && $data->schedule !== ScheduleKind::Weekdays) {
            throw ValidationException::withMessages(['schedule' => 'Metas de faixa precisam de dias definidos.']);
        }

        if ($method === KpiMethod::Occurrences && $data->schedule === ScheduleKind::None) {
            throw ValidationException::withMessages(['schedule' => 'Metas de frequência precisam de uma agenda.']);
        }

        foreach ($data->milestones as $milestone) {
            if ($milestone['due_on'] !== null && ! CarbonImmutable::parse($milestone['due_on'])->betweenIncluded($data->startsOn, $data->endsOn)) {
                throw ValidationException::withMessages(['milestones' => 'O prazo de cada etapa precisa ficar dentro do período da meta.']);
            }
        }

        $this->assertSchedule($data->schedule, $data->weekdays, $data->timesPerWeek);
    }

    /** @param list<int> $weekdays */
    private function assertSchedule(ScheduleKind $schedule, array $weekdays, ?int $timesPerWeek): void
    {
        if ($schedule === ScheduleKind::Weekdays && ($weekdays === [] || array_diff($weekdays, range(1, 7)) !== [])) {
            throw ValidationException::withMessages(['weekdays' => 'Marque ao menos um dia da semana.']);
        }

        if ($schedule === ScheduleKind::Flexible && ($timesPerWeek === null || $timesPerWeek < 1 || $timesPerWeek > 7)) {
            throw ValidationException::withMessages(['times_per_week' => 'Informe de 1 a 7 vezes por semana.']);
        }
    }

    /**
     * Valida e normaliza os limites de um indicador conforme o método.
     *
     * @param  array<string, mixed>  $kpi
     * @return array<string, mixed>
     */
    private function targets(array $kpi, CarbonImmutable $startsOn, CarbonImmutable $endsOn): array
    {
        $method = KpiMethod::from($kpi['method']);
        $fail = fn (string $message) => throw ValidationException::withMessages(['kpis' => '“'.$kpi['name'].'”: '.$message]);
        $target = $kpi['target'] ?? null;
        $empty = ['target' => null, 'initial' => null, 'range_min' => null, 'range_max' => null, 'distribution' => Distribution::None, 'monthly_plan' => null];

        if ($method === KpiMethod::Sum) {
            if ($target === null) {
                return $kpi['is_primary'] ? $fail('informe um alvo maior que zero.') : $empty;
            }
            if (Decimal::of($target)->compare(0) <= 0) {
                $fail('informe um alvo maior que zero.');
            }

            $distribution = Distribution::from($kpi['distribution'] ?? 'none');
            $plan = null;
            if ($distribution === Distribution::Monthly) {
                $plan = $kpi['monthly_plan'] ?? $this->evenMonthlyPlan($target, $startsOn, $endsOn);
                if (Decimal::sum(array_values($plan))->compare($target) !== 0) {
                    $plan = $this->evenMonthlyPlan($target, $startsOn, $endsOn);
                }
            }

            return ['target' => $target, 'distribution' => $distribution, 'monthly_plan' => $plan] + $empty;
        }

        if ($method === KpiMethod::Baseline) {
            $initial = $kpi['initial'] ?? null;
            if ($target === null || $initial === null) {
                $fail('informe o valor inicial e o alvo.');
            }
            if (Decimal::of($target)->compare($initial) === 0) {
                $fail('o alvo precisa ser diferente do valor inicial.');
            }

            return ['target' => $target, 'initial' => $initial] + $empty;
        }

        if ($method === KpiMethod::Range) {
            $min = $kpi['range_min'] ?? null;
            $max = $kpi['range_max'] ?? null;
            if ($min === null || $max === null || Decimal::of($max)->compare($min) < 0) {
                $fail('informe um mínimo e um máximo válidos para a faixa.');
            }

            return ['range_min' => $min, 'range_max' => $max] + $empty;
        }

        return $empty;
    }

    /** @return array<string, string> */
    private function evenMonthlyPlan(string $target, CarbonImmutable $startsOn, CarbonImmutable $endsOn): array
    {
        $months = [];
        for ($month = $startsOn->startOfMonth(); $month <= $endsOn; $month = $month->addMonth()) {
            $months[] = $month->format('Y-m');
        }

        $share = Decimal::of($target)->div(count($months), 10)->round(2, \RoundingMode::TowardsZero);
        $plan = array_fill_keys($months, Decimal::normalize($share));
        $last = array_key_last($plan);
        $plan[$last] = Decimal::normalize(Decimal::of($target)->sub($share->mul(count($months) - 1)));

        return $plan;
    }
}
