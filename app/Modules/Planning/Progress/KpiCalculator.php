<?php

namespace App\Modules\Planning\Progress;

use App\Modules\Planning\Enums\Distribution;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\KpiPeriod;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\KpiVersion;
use App\Modules\Planning\Models\Measurement;
use App\Modules\Planning\Models\Milestone;
use App\Modules\Planning\Models\Occurrence;
use App\Modules\Planning\Support\Decimal;
use Carbon\CarbonImmutable;
use RoundingMode;

/**
 * Fonte única das regras de cálculo. Painel, detalhe e revisão usam este serviço.
 *
 * Espera a meta com versões, indicadores, registros, ocorrências e etapas já carregados.
 */
final class KpiCalculator
{
    public function __construct(private readonly ScheduleCalculator $schedule) {}

    /** @param array<int, array<string, mixed>> $balances leituras de FinancialSource, por id da meta financeira */
    public function calculate(Goal $goal, Kpi $kpi, Week $week, array $balances = []): KpiResult
    {
        return match ($kpi->method) {
            KpiMethod::Occurrences => $this->occurrences($goal, $kpi, $week),
            KpiMethod::Sum => $this->sum($goal, $kpi, $week),
            KpiMethod::FinancialBalance => $this->financialBalance($kpi, $balances),
            KpiMethod::Milestones => $this->milestones($goal, $week),
            KpiMethod::Baseline => $this->baseline($goal, $kpi, $week),
            KpiMethod::Range => $this->range($goal, $kpi, $week),
            KpiMethod::RemainingPerMonth => $this->remainingPerMonth($goal, $week, $balances),
            KpiMethod::OverdueMilestones => $this->overdueMilestones($goal, $week),
            KpiMethod::MeasuredDays => $this->measuredDays($goal, $kpi, $week),
            KpiMethod::Average => $this->average($goal, $kpi, $week),
        };
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function period(Goal $goal, KpiPeriod $period, Week $week): array
    {
        $cutoff = $week->cutoff();

        return match ($period) {
            KpiPeriod::Week => [$week->start, $week->end],
            KpiPeriod::Month => [$cutoff->startOfMonth(), $cutoff->endOfMonth()->startOfDay()],
            KpiPeriod::Goal => [$goal->starts_on, $goal->ends_on],
        };
    }

    /**
     * Um valor por dia, conforme a regra do indicador para vários registros no mesmo dia.
     *
     * @return array<string, string>
     */
    public function dayValues(Kpi $kpi, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $kpi->measurements
            ->filter(fn (Measurement $item): bool => $item->voided_at === null && $item->measured_on->betweenIncluded($from, $to))
            ->sortBy([['measured_on', 'asc'], ['id', 'asc']])
            ->groupBy(fn (Measurement $item): string => $item->measured_on->toDateString())
            ->map(fn ($items): string => $kpi->day_aggregation === 'sum'
                ? Decimal::normalize(Decimal::sum($items->pluck('value')))
                : $items->last()->value)
            ->all();
    }

    public function netSum(Kpi $kpi, CarbonImmutable $from, CarbonImmutable $to): string
    {
        return Decimal::normalize(Decimal::sum(
            $kpi->measurements
                ->filter(fn (Measurement $item): bool => $item->voided_at === null && $item->measured_on->betweenIncluded($from, $to))
                ->pluck('value')
        ));
    }

    public function completedCount(Goal $goal, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return $goal->occurrences
            ->filter(fn (Occurrence $item): bool => $item->completed_at !== null && $item->occurs_on->betweenIncluded($from, $to))
            ->count();
    }

    /** Valor acumulado que o plano prevê até o fim da data informada. */
    public function plannedAccumulation(Goal $goal, KpiVersion $version, CarbonImmutable $date): ?string
    {
        if ($version->target === null || $version->distribution === Distribution::None) {
            return null;
        }

        if ($date < $goal->starts_on) {
            return Decimal::normalize(Decimal::of(0));
        }

        $date = $date->min($goal->ends_on);

        if ($version->distribution === Distribution::Monthly) {
            $months = collect($version->monthly_plan ?? [])->filter(
                fn (string $amount, string $month): bool => CarbonImmutable::parse($month.'-01')->endOfMonth()->startOfDay() <= $date
                    || ($date->equalTo($goal->ends_on) && $month <= $date->format('Y-m'))
            );

            return Decimal::normalize(Decimal::sum($months->values()));
        }

        $totalDays = (int) $goal->starts_on->diffInDays($goal->ends_on) + 1;
        $elapsed = (int) $goal->starts_on->diffInDays($date) + 1;

        return Decimal::normalize(Decimal::of($version->target)->mul($elapsed)->div($totalDays, 10));
    }

    private function occurrences(Goal $goal, Kpi $kpi, Week $week): KpiResult
    {
        [$from, $to] = $this->period($goal, $kpi->period, $week);
        $planned = $this->schedule->plannedCount($goal, $from, $to);
        $done = $this->completedCount($goal, $from, min($to, $week->cutoff()));

        if ($planned === 0) {
            return KpiResult::noData('Nenhuma ação prevista neste período.', measured: $done, expected: 0);
        }

        $pace = null;
        if (! $this->schedule->isFlexibleOn($goal, $week->cutoff())) {
            $pace = (string) $this->schedule->plannedCount($goal, $from, min($to, $week->closedUntil()));
        }

        return new KpiResult(
            value: (string) $done,
            target: (string) $planned,
            ratio: Decimal::percent(Decimal::of($done), Decimal::of($planned)),
            measured: $done,
            expected: $planned,
            pending: max(0, $planned - $done),
            pace: $pace,
        );
    }

    private function sum(Goal $goal, Kpi $kpi, Week $week): KpiResult
    {
        [$from, $to] = $this->period($goal, $kpi->period, $week);
        $cutoff = $week->cutoff();
        $value = $this->netSum($kpi, $from, min($to, $cutoff));
        $version = $kpi->versionOn($cutoff);
        $target = $version->target;
        $hasTarget = $target !== null && Decimal::of($target)->compare(0) > 0;

        // Sem alvo e sem registros não há o que afirmar; com alvo, o acumulado parte de zero.
        if (! $hasTarget && $this->dayValues($kpi, $from, min($to, $cutoff)) === []) {
            return KpiResult::noData('Nenhum registro neste período.');
        }

        return new KpiResult(
            value: $value,
            target: $hasTarget ? $target : null,
            ratio: $hasTarget ? Decimal::percent(Decimal::of($value), Decimal::of($target)) : null,
            pace: $kpi->period === KpiPeriod::Goal ? $this->plannedAccumulation($goal, $version, $week->closedUntil()) : null,
        );
    }

    /** @param array<int, array<string, mixed>> $balances */
    private function financialBalance(Kpi $kpi, array $balances): KpiResult
    {
        $balance = $balances[$kpi->financial_goal_id] ?? null;

        if ($balance === null) {
            return KpiResult::noData('Fonte indisponível. A meta financeira foi excluída ou está sem contas ativas.');
        }

        return new KpiResult(
            value: $balance['saved'],
            target: $balance['target'],
            ratio: Decimal::percent(Decimal::of($balance['saved']), Decimal::of($balance['target'])),
            source: $balance['source'],
        );
    }

    private function milestones(Goal $goal, Week $week): KpiResult
    {
        $total = Decimal::sum($goal->milestones->pluck('weight'));

        if ($total->compare(0) <= 0) {
            return KpiResult::noData('Cadastre ao menos uma etapa para medir o avanço.');
        }

        $done = $goal->milestones->filter(fn (Milestone $item): bool => $this->isMilestoneDone($item, $week));
        $weight = Decimal::sum($done->pluck('weight'));
        $dated = $goal->milestones->whereNotNull('due_on');

        return new KpiResult(
            value: Decimal::normalize($weight),
            target: Decimal::normalize($total),
            ratio: Decimal::percent($weight, $total),
            measured: $done->count(),
            expected: $goal->milestones->count(),
            pending: $goal->milestones->count() - $done->count(),
            pace: $dated->isEmpty() ? null : Decimal::normalize(Decimal::sum(
                $dated->filter(fn (Milestone $item): bool => $item->due_on <= $week->closedUntil())->pluck('weight')
            )),
        );
    }

    private function baseline(Goal $goal, Kpi $kpi, Week $week): KpiResult
    {
        [$from, $to] = $this->period($goal, $kpi->period, $week);
        $version = $kpi->versionOn($week->cutoff());
        $days = array_values($this->dayValues($kpi, $from, min($to, $week->cutoff())));
        [$measured, $expected, $pending] = $this->coverage($goal, $kpi, $from, $to, $week);

        if ($version->initial === null || $version->target === null || Decimal::of($version->initial)->compare($version->target) === 0) {
            return KpiResult::noData('Defina um valor inicial diferente do alvo.', $version->target);
        }

        if ($days === []) {
            return KpiResult::noData('Nenhuma medição registrada neste período.', $version->target, $measured, $expected, $pending);
        }

        $current = $kpi->aggregation === 'last' ? Decimal::of(end($days)) : Decimal::average($days);

        return new KpiResult(
            value: Decimal::normalize($current),
            target: $version->target,
            ratio: Decimal::percent($current->sub($version->initial), Decimal::of($version->target)->sub($version->initial)),
            measured: $measured,
            expected: $expected,
            pending: $pending,
        );
    }

    private function range(Goal $goal, Kpi $kpi, Week $week): KpiResult
    {
        [$from, $to] = $this->period($goal, $kpi->period, $week);
        $dates = $this->schedule->plannedDates($goal, $from, min($to, $week->closedUntil()));
        $values = $this->dayValues($kpi, $from, $to);
        $current = $kpi->versionOn($week->cutoff());
        $inside = 0;
        $measured = 0;

        foreach ($dates as $date) {
            $value = $values[$date->toDateString()] ?? null;
            if ($value === null) {
                continue;
            }

            $measured++;
            $version = $kpi->versionOn($date);
            $number = Decimal::of($value);
            if ($number->compare($version->range_min ?? $value) >= 0 && $number->compare($version->range_max ?? $value) <= 0) {
                $inside++;
            }
        }

        $expected = count($dates);

        if ($expected === 0) {
            return KpiResult::noData('Nenhum dia previsto foi encerrado neste período. O dia de hoje entra na conta amanhã.', measured: 0, expected: 0);
        }

        return new KpiResult(
            value: (string) $inside,
            target: (string) $expected,
            ratio: Decimal::percent(Decimal::of($inside), Decimal::of($expected)),
            measured: $measured,
            expected: $expected,
            pending: $expected - $measured,
            min: $current->range_min,
            max: $current->range_max,
        );
    }

    /** @param array<int, array<string, mixed>> $balances */
    private function remainingPerMonth(Goal $goal, Week $week, array $balances): KpiResult
    {
        $primary = $goal->primaryKpi();
        $cutoff = $week->cutoff();
        $linked = $primary->method === KpiMethod::FinancialBalance;
        $balance = $linked ? $this->financialBalance($primary, $balances) : null;

        if ($balance?->hasData() === false) {
            return $balance;
        }

        $target = $balance === null ? $primary->versionOn($cutoff)->target : $balance->target;

        if ($target === null || ! ($linked || $primary->method === KpiMethod::Sum)) {
            return KpiResult::noData('Depende de um alvo no indicador principal.');
        }

        if ($cutoff > $goal->ends_on) {
            return KpiResult::noData('O prazo desta meta terminou.');
        }

        $remaining = Decimal::of($target)->sub($balance->value ?? $this->netSum($primary, $goal->starts_on, $cutoff));
        $from = $cutoff->max($goal->starts_on);
        $months = ($goal->ends_on->year - $from->year) * 12 + $goal->ends_on->month - $from->month + 1;
        $value = $remaining->compare(0) <= 0
            ? Decimal::of(0)
            : $remaining->div($months, 10)->round(2, RoundingMode::PositiveInfinity);

        return new KpiResult(value: Decimal::normalize($value), expected: $months, source: $balance?->source);
    }

    private function overdueMilestones(Goal $goal, Week $week): KpiResult
    {
        if ($goal->milestones->isEmpty()) {
            return KpiResult::noData('Cadastre ao menos uma etapa para acompanhar prazos.');
        }

        return new KpiResult(value: (string) $goal->milestones
            ->filter(fn (Milestone $item): bool => $item->due_on !== null
                && $item->due_on <= $week->closedUntil()
                && ! $this->isMilestoneDone($item, $week))
            ->count());
    }

    private function measuredDays(Goal $goal, Kpi $kpi, Week $week): KpiResult
    {
        [$from, $to] = $this->period($goal, $kpi->period, $week);
        [$measured, $expected, $pending] = $this->coverage($goal, $goal->primaryKpi(), $from, $to, $week);

        if ($expected === 0) {
            return KpiResult::noData('Nenhum dia previsto foi encerrado neste período.', measured: 0, expected: 0);
        }

        return new KpiResult(
            value: (string) $measured,
            target: (string) $expected,
            ratio: Decimal::percent(Decimal::of((int) $measured), Decimal::of((int) $expected)),
            measured: $measured,
            expected: $expected,
            pending: $pending,
        );
    }

    private function average(Goal $goal, Kpi $kpi, Week $week): KpiResult
    {
        [$from, $to] = $this->period($goal, $kpi->period, $week);
        $days = array_values($this->dayValues($goal->primaryKpi(), $from, min($to, $week->cutoff())));

        return $days === []
            ? KpiResult::noData('Nenhuma medição registrada neste período.')
            : new KpiResult(value: Decimal::normalize(Decimal::average($days)), measured: count($days));
    }

    private function isMilestoneDone(Milestone $milestone, Week $week): bool
    {
        return $milestone->completed_on !== null && $milestone->completed_on <= $week->cutoff();
    }

    /**
     * Dias previstos já encerrados que têm registro.
     *
     * @return array{0: int|null, 1: int|null, 2: int}
     */
    private function coverage(Goal $goal, Kpi $kpi, CarbonImmutable $from, CarbonImmutable $to, Week $week): array
    {
        $last = min($to, $week->closedUntil());
        $dates = $this->schedule->plannedDates($goal, $from, $last);
        $values = $this->dayValues($kpi, $from, $last);
        $measured = count(array_filter($dates, fn (CarbonImmutable $date): bool => isset($values[$date->toDateString()])));
        $expected = $this->schedule->plannedCount($goal, $from, $last);

        return [$measured, $expected, max(0, $expected - $measured)];
    }
}
