<?php

namespace App\Modules\Planning\Enums;

enum Distribution: string
{
    case None = 'none';
    case Linear = 'linear';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sem plano de ritmo',
            self::Linear => 'Distribuição linear até o prazo',
            self::Monthly => 'Plano mensal',
        };
    }
}
