<?php

namespace App\Modules\Planning\Enums;

enum ReviewDecision: string
{
    case Keep = 'keep';
    case Adjust = 'adjust';
    case Pause = 'pause';
    case Replace = 'replace';

    public function label(): string
    {
        return match ($this) {
            self::Keep => 'Manter',
            self::Adjust => 'Ajustar',
            self::Pause => 'Pausar',
            self::Replace => 'Substituir a prioridade',
        };
    }
}
