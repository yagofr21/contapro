<?php

namespace App\Modules\Planning\Services;

use App\Modules\Planning\Enums\ScheduleKind;
use Carbon\CarbonImmutable;

/**
 * Dados já validados para criar uma meta.
 */
final readonly class GoalData
{
    /**
     * @param  list<int>  $weekdays
     * @param  list<array<string, mixed>>  $kpis
     * @param  list<string>  $steps
     * @param  list<array{title: string, weight: string, due_on: string|null}>  $milestones
     */
    public function __construct(
        public string $title,
        public string $commitment,
        public CarbonImmutable $startsOn,
        public CarbonImmutable $endsOn,
        public ScheduleKind $schedule,
        public array $weekdays,
        public ?int $timesPerWeek,
        public array $kpis,
        public string $clientKey,
        public array $steps = [],
        public array $milestones = [],
        public bool $makePriority = false,
        public ?int $inboxItemId = null,
    ) {}
}
