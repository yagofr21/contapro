<?php

namespace App\Modules\Planning\Enums;

enum ScheduleKind: string
{
    case Weekdays = 'weekdays';
    case Flexible = 'flexible';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Weekdays => 'Dias definidos',
            self::Flexible => 'Vezes por semana, em qualquer dia',
            self::None => 'Sem agenda',
        };
    }
}
