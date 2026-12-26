<?php

namespace App\Modules\Planning\Progress;

use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Support\Decimal;
use App\Modules\Planning\Support\Format;
use Carbon\CarbonImmutable;

/**
 * Séries históricas para o gráfico e a tabela equivalente. Lacunas continuam nulas.
 */
final class ChartSeries
{
    private const array MONTHS = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

    public function __construct(private readonly KpiCalculator $calculator, private readonly ScheduleCalculator $schedule) {}

    /**
     * @return array{kind: string, labels: list<string>, actual: list<string|null>, planned: list<string|null>, actualLabel: string, plannedLabel: string|null, min: string|null, max: string|null, unit: string, summary: string}|null
     */
    public function for(Goal $goal, Kpi $kpi, CarbonImmutable $today): ?array
    {
        return match ($kpi->method) {
            KpiMethod::Occurrences => $this->weekly($goal, $kpi, $today, 'bars', 'Realizadas', 'Previstas'),
            KpiMethod::Baseline => $this->weekly($goal, $kpi, $today, 'line', $kpi->aggregation === 'last' ? 'Última medição da semana' : 'Média da semana', 'Alvo'),
            KpiMethod::Sum => $this->monthly($goal, $kpi, $today),
            KpiMethod::Range => $this->daily($goal, $kpi, $today),
            default => null,
        };
    }

    /** @return array{kind: string, labels: list<string>, actual: list<string|null>, planned: list<string|null>, actualLabel: string, plannedLabel: string|null, min: string|null, max: string|null, unit: string, summary: string} */
    private function weekly(Goal $goal, Kpi $kpi, CarbonImmutable $today, string $kind, string $actualLabel, string $plannedLabel): array
    {
        $last = $today->min($goal->ends_on)->startOfWeek(CarbonImmutable::MONDAY);
        $start = $goal->starts_on->startOfWeek(CarbonImmutable::MONDAY)->max($last->subWeeks(11));
        $labels = $actual = $planned = [];

        for ($monday = $start; $monday <= $last; $monday = $monday->addWeek()) {
            $week = new Week($monday, $today);
            $labels[] = Format::shortDate($monday);

            if ($kpi->method === KpiMethod::Occurrences) {
                $expected = $this->schedule->plannedCount($goal, $week->start, $week->end);
                $done = $this->calculator->completedCount($goal, $week->start, $week->cutoff());
                $planned[] = (string) $expected;
                $actual[] = $expected === 0 && $done === 0 ? null : (string) $done;
            } else {
                $values = array_values($this->calculator->dayValues($kpi, $week->start, $week->cutoff()));
                $actual[] = $values === [] ? null : ($kpi->aggregation === 'last' ? end($values) : Decimal::normalize(Decimal::average($values)));
                $planned[] = $kpi->versionOn($week->cutoff())->target;
            }
        }

        $withData = count(array_filter($actual, fn (?string $value): bool => $value !== null));

        return $this->series($kind, $labels, $actual, $planned, $actualLabel, $plannedLabel, $kpi, $withData === 0
            ? 'Ainda não há semanas com registro.'
            : $withData.' de '.count($labels).' semanas com registro.');
    }

    /** @return array{kind: string, labels: list<string>, actual: list<string|null>, planned: list<string|null>, actualLabel: string, plannedLabel: string|null, min: string|null, max: string|null, unit: string, summary: string} */
    private function monthly(Goal $goal, Kpi $kpi, CarbonImmutable $today): array
    {
        $labels = $actual = $planned = [];
        $version = $kpi->versionOn($today);

        for ($month = $goal->starts_on->startOfMonth(); $month <= $goal->ends_on; $month = $month->addMonth()) {
            $end = $month->endOfMonth()->startOfDay()->min($goal->ends_on);
            $labels[] = self::MONTHS[$month->month - 1].'/'.$month->format('y');
            $actual[] = $month > $today ? null : $this->calculator->netSum($kpi, $goal->starts_on, $end->min($today));
            $planned[] = $this->calculator->plannedAccumulation($goal, $version, $end);
        }

        $hasPlan = array_filter($planned, fn (?string $value): bool => $value !== null) !== [];
        $total = $this->calculator->netSum($kpi, $goal->starts_on, $today);
        $summary = 'Acumulado até hoje: '.Format::value($total, $kpi).'.';

        if ($version->target !== null) {
            $summary .= ' Alvo: '.Format::value($version->target, $kpi).' até '.Format::date($goal->ends_on).'.';
        }

        return $this->series('line', $labels, $actual, $planned, 'Realizado acumulado', $hasPlan ? 'Planejado' : null, $kpi, $summary);
    }

    /** @return array{kind: string, labels: list<string>, actual: list<string|null>, planned: list<string|null>, actualLabel: string, plannedLabel: string|null, min: string|null, max: string|null, unit: string, summary: string} */
    private function daily(Goal $goal, Kpi $kpi, CarbonImmutable $today): array
    {
        $last = $today->min($goal->ends_on);
        $dates = $this->schedule->plannedDates($goal, $last->subDays(27), $last);
        $values = $this->calculator->dayValues($kpi, $last->subDays(27), $last);
        $actual = array_map(fn (CarbonImmutable $date): ?string => $values[$date->toDateString()] ?? null, $dates);
        $version = $kpi->versionOn($last);
        $measured = count(array_filter($actual, fn (?string $value): bool => $value !== null));

        return $this->series(
            'range',
            array_map(fn (CarbonImmutable $date): string => Format::shortDate($date), $dates),
            $actual,
            array_fill(0, count($dates), null),
            'Registrado no dia',
            null,
            $kpi,
            'Faixa de '.Format::value($version->range_min ?? '0', $kpi).' a '.Format::value($version->range_max ?? '0', $kpi).'. '.$measured.' de '.count($dates).' dias previstos com registro nas últimas quatro semanas.',
            $version->range_min,
            $version->range_max,
        );
    }

    /**
     * @param  list<string>  $labels
     * @param  list<string|null>  $actual
     * @param  list<string|null>  $planned
     * @return array{kind: string, labels: list<string>, actual: list<string|null>, planned: list<string|null>, actualLabel: string, plannedLabel: string|null, min: string|null, max: string|null, unit: string, summary: string}
     */
    private function series(string $kind, array $labels, array $actual, array $planned, string $actualLabel, ?string $plannedLabel, Kpi $kpi, string $summary, ?string $min = null, ?string $max = null): array
    {
        return compact('kind', 'labels', 'actual', 'planned', 'actualLabel', 'plannedLabel', 'min', 'max') + ['unit' => $kpi->unit_label, 'summary' => $summary];
    }
}
