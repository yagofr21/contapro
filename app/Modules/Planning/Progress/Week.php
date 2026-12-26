<?php

namespace App\Modules\Planning\Progress;

use Carbon\CarbonImmutable;

/**
 * Semana de segunda a domingo observada a partir de uma data "hoje".
 */
final readonly class Week
{
    public CarbonImmutable $start;

    public CarbonImmutable $end;

    public function __construct(CarbonImmutable $date, public CarbonImmutable $today)
    {
        $this->start = $date->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $this->end = $this->start->addDays(6);
    }

    /** Última data cujos registros entram no cálculo. */
    public function cutoff(): CarbonImmutable
    {
        return $this->today < $this->end ? $this->today : $this->end;
    }

    /** Último dia já encerrado; hoje só encerra à meia-noite. */
    public function closedUntil(): CarbonImmutable
    {
        return $this->today > $this->end ? $this->end : $this->today->subDay();
    }

    public function label(): string
    {
        return $this->start->format('d/m').' a '.$this->end->format('d/m/Y');
    }
}
