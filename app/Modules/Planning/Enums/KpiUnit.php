<?php

namespace App\Modules\Planning\Enums;

enum KpiUnit: string
{
    case Count = 'count';
    case Minutes = 'minutes';
    case Hours = 'hours';
    case Currency = 'currency';
    case Percent = 'percent';
    case Decimal = 'decimal';

    public function label(): string
    {
        return match ($this) {
            self::Count => 'Contagem',
            self::Minutes => 'Duração em minutos',
            self::Hours => 'Duração em horas',
            self::Currency => 'Moeda',
            self::Percent => 'Percentual',
            self::Decimal => 'Medida decimal',
        };
    }
}
