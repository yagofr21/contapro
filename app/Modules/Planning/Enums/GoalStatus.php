<?php

namespace App\Modules\Planning\Enums;

enum GoalStatus: string
{
    case Active = 'active';
    case Maintenance = 'maintenance';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Em foco',
            self::Maintenance => 'Em manutenção',
            self::Completed => 'Concluída',
            self::Archived => 'Arquivada',
        };
    }

    /** Metas que ainda geram ações e aceitam registros. */
    public function isRunning(): bool
    {
        return $this === self::Active || $this === self::Maintenance;
    }
}
