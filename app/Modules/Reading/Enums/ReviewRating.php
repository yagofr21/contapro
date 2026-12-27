<?php

namespace App\Modules\Reading\Enums;

enum ReviewRating: string
{
    case Again = 'again';
    case Good = 'good';
    case Easy = 'easy';

    public function label(): string
    {
        return match ($this) {
            self::Again => 'Difícil',
            self::Good => 'Bom',
            self::Easy => 'Fácil',
        };
    }

    /** Dias até o trecho voltar, a partir do intervalo anterior. */
    public function nextInterval(int $previous): int
    {
        return match ($this) {
            self::Again => 1,
            self::Good => min(180, max(3, $previous * 2)),
            self::Easy => min(365, max(7, $previous * 3)),
        };
    }
}
