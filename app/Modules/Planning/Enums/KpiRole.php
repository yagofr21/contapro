<?php

namespace App\Modules\Planning\Enums;

enum KpiRole: string
{
    case Execution = 'execution';
    case Result = 'result';

    public function label(): string
    {
        return match ($this) {
            self::Execution => 'Execução',
            self::Result => 'Resultado',
        };
    }
}
