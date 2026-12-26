<?php

namespace App\Modules\Planning\Enums;

enum InboxStatus: string
{
    case Open = 'open';
    case Later = 'later';
    case Converted = 'converted';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Para organizar',
            self::Later => 'Para depois',
            self::Converted => 'Virou meta',
            self::Archived => 'Arquivada',
        };
    }
}
