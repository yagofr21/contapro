<?php

namespace App\Modules\Planning\Support;

use App\Enums\Currency;
use App\Modules\Planning\Enums\Distribution;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\KpiPeriod;
use App\Modules\Planning\Enums\KpiRole;
use App\Modules\Planning\Enums\KpiUnit;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Services\TypeCatalog;

/**
 * Opções dos campos de indicador e agenda.
 */
final class KpiOptions
{
    /** @return array<string, mixed> */
    public static function all(): array
    {
        $options = fn (array $cases): array => array_map(fn ($case): array => ['value' => $case->value, 'label' => $case->label()], $cases);

        return [
            'methods' => array_map(fn (KpiMethod $method): array => [
                'value' => $method->value, 'label' => $method->label(), 'source' => $method->source(), 'primary' => $method->canBePrimary(),
            ], KpiMethod::selectable()),
            'roles' => $options(KpiRole::cases()),
            'units' => $options(KpiUnit::cases()),
            'periods' => $options(KpiPeriod::cases()),
            'distributions' => $options(Distribution::cases()),
            'schedules' => $options(ScheduleKind::cases()),
            'currencies' => array_column(Currency::cases(), 'value'),
            'fields' => TypeCatalog::FIELDS,
        ];
    }
}
