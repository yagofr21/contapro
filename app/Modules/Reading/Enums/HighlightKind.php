<?php

namespace App\Modules\Reading\Enums;

enum HighlightKind: string
{
    case Highlight = 'highlight';
    case Note = 'note';

    public function label(): string
    {
        return match ($this) {
            self::Highlight => 'Destaque',
            self::Note => 'Nota',
        };
    }
}
