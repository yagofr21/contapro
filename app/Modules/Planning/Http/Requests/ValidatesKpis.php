<?php

namespace App\Modules\Planning\Http\Requests;

use App\Enums\Currency;
use App\Modules\Planning\Enums\Distribution;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\KpiPeriod;
use App\Modules\Planning\Enums\KpiRole;
use App\Modules\Planning\Enums\KpiUnit;
use App\Modules\Planning\Services\TypeCatalog;
use Illuminate\Validation\Rule;

/**
 * Regras dos indicadores, usadas no cadastro da meta e no catálogo de tipos.
 */
trait ValidatesKpis
{
    private const array KPI_FIELDS = ['name', 'method', 'role', 'unit', 'unit_label', 'period', 'aggregation', 'day_aggregation', 'distribution', 'currency', 'is_primary'];

    /** @return array<string, mixed> */
    protected function kpiRules(): array
    {
        return [
            'kpis' => ['required', 'array', 'list', 'min:1', 'max:8'],
            'kpis.*' => ['array'],
            'kpis.*.name' => ['required', 'string', 'max:80'],
            'kpis.*.method' => ['required', Rule::enum(KpiMethod::class)->only(KpiMethod::selectable())],
            'kpis.*.role' => ['required', Rule::enum(KpiRole::class)],
            'kpis.*.unit' => ['required', Rule::enum(KpiUnit::class)],
            'kpis.*.unit_label' => ['required', 'string', 'max:30'],
            'kpis.*.period' => ['required', Rule::enum(KpiPeriod::class)],
            'kpis.*.aggregation' => ['required', 'in:average,last'],
            'kpis.*.day_aggregation' => ['required', 'in:sum,last'],
            'kpis.*.distribution' => ['required', Rule::enum(Distribution::class)],
            'kpis.*.currency' => ['nullable', 'required_if:kpis.*.unit,currency', Rule::enum(Currency::class)],
            'kpis.*.is_primary' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function kpiAttributes(): array
    {
        return ['kpis' => 'indicadores', 'kpis.*.name' => 'nome do indicador', 'kpis.*.unit_label' => 'nome da unidade', 'kpis.*.currency' => 'moeda'];
    }

    /**
     * @param  list<string>  $extra
     * @return list<array<string, mixed>>
     */
    protected function normalizedKpis(array $extra = []): array
    {
        $kpis = array_map(function (array $kpi) use ($extra): array {
            $kpi = collect($kpi)->only([...self::KPI_FIELDS, ...$extra])->all();
            $kpi['is_primary'] = (bool) $kpi['is_primary'];
            $kpi['currency'] = $kpi['unit'] === KpiUnit::Currency->value ? $kpi['currency'] : null;

            return $kpi;
        }, array_values($this->validated('kpis')));
        TypeCatalog::assertTemplates($kpis);

        return $kpis;
    }
}
