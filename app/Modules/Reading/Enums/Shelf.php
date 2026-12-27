<?php

namespace App\Modules\Reading\Enums;

enum Shelf: string
{
    case Reading = 'em-leitura';
    case Unread = 'nao-iniciados';
    case Finished = 'concluidos';

    public function label(): string
    {
        return match ($this) {
            self::Reading => 'Em leitura',
            self::Unread => 'Não iniciados',
            self::Finished => 'Concluídos',
        };
    }

    /** Situação de um único livro. */
    public function bookLabel(): string
    {
        return match ($this) {
            self::Reading => 'Em leitura',
            self::Unread => 'Não iniciado',
            self::Finished => 'Concluído',
        };
    }
}
