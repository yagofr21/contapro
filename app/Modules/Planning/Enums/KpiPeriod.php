<?php

namespace App\Modules\Planning\Enums;

enum KpiPeriod: string
{
    case Week = 'week';
    case Month = 'month';
    case Goal = 'goal';

    public function label(): string
    {
        return match ($this) {
            self::Week => 'Semana',
            self::Month => 'Mês',
            self::Goal => 'Toda a vigência',
        };
    }
}
