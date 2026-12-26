<?php

namespace App\Modules\Planning\Progress;

use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\Milestone;
use App\Modules\Planning\Support\Format;
use App\Modules\Planning\Support\KpiView;
use Carbon\CarbonImmutable;

/**
 * Situação de uma meta no dia: próxima ação, trilha da semana e indicadores.
 */
final readonly class GoalCard
{
    private const array DAYS = ['segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo'];

    /**
     * @param  'complete'|'measure'|'milestone'|'done'|'idle'  $state
     * @param  list<array{day: string, date: string, state: string, today: bool}>  $trail
     * @param  array<int, KpiView>  $kpis
     */
    private function __construct(
        public Goal $goal,
        public Kpi $primary,
        public string $state,
        public string $hint,
        public bool $canComplete,
        public bool $completedToday,
        public ?Milestone $milestone,
        public array $trail,
        public array $kpis,
        public int $pending,
    ) {}

    /** @param array<int, KpiResult> $results */
    public static function make(Goal $goal, array $results, Week $week, ScheduleCalculator $schedule): self
    {
        $today = $week->today;
        $primary = $goal->primaryKpi();
        $method = $primary->method;
        $allowed = $schedule->acceptsActionOn($goal, $today);
        $completed = $goal->occurrences->contains(fn ($item): bool => $item->completed_at !== null && $item->occurs_on->equalTo($today));
        $measured = $goal->kpis->contains(fn (Kpi $kpi): bool => $kpi->is_primary && $kpi->measurements->contains(fn ($item): bool => $item->voided_at === null && $item->measured_on->equalTo($today)));
        $milestone = $goal->milestones->whereNull('completed_on')->sortBy(fn (Milestone $item): string => ($item->due_on?->toDateString() ?? '9999').sprintf('%05d', $item->position))->first();
        $quotaDone = $method === KpiMethod::Occurrences && $results[$primary->id]->hasData() && $results[$primary->id]->pending === 0;

        [$state, $hint] = match (true) {
            ! $goal->status->isRunning() => ['idle', $goal->status->label()],
            $today < $goal->starts_on => ['idle', 'Começa em '.Format::date($goal->starts_on)],
            $today > $goal->ends_on => ['idle', 'Prazo encerrado em '.Format::date($goal->ends_on)],
            $goal->isPausedOn($today) => ['idle', 'Em pausa'],
            $method === KpiMethod::Milestones => $milestone === null
                ? ['done', 'Todas as etapas concluídas']
                : ['milestone', $milestone->due_on === null ? 'Próxima etapa' : 'Próxima etapa, até '.Format::shortDate($milestone->due_on)],
            $method === KpiMethod::Occurrences => match (true) {
                $completed => ['done', 'Feito hoje'],
                $quotaDone => ['done', 'Previsto da semana completo'],
                $allowed => ['complete', $schedule->isFlexibleOn($goal, $today) ? 'Pode ser hoje ou outro dia da semana' : 'Previsto para hoje'],
                default => ['idle', self::next($goal, $today, $schedule)],
            },
            $method === KpiMethod::FinancialBalance => match (true) {
                $completed => ['done', 'Feito hoje'],
                $allowed => ['complete', 'Ação prevista para hoje'],
                default => ['idle', 'Acompanhada pelo saldo da meta financeira'],
            },
            $measured && ! ($method === KpiMethod::Sum) => ['done', 'Registrado hoje'],
            $method === KpiMethod::Sum => ['measure', $allowed && ! $completed ? 'Ação prevista para hoje' : 'Registre quando houver movimento'],
            $allowed => ['measure', 'Registro de hoje pendente'],
            default => ['idle', self::next($goal, $today, $schedule)],
        };

        return new self(
            goal: $goal,
            primary: $primary,
            state: $state,
            hint: $hint,
            canComplete: $allowed && ! $completed && in_array($method, [KpiMethod::Occurrences, KpiMethod::Sum, KpiMethod::FinancialBalance], true),
            completedToday: $completed,
            milestone: $milestone,
            trail: self::trail($goal, $week, $schedule),
            kpis: $goal->kpis->mapWithKeys(fn (Kpi $kpi): array => [$kpi->id => KpiView::make($kpi, $results[$kpi->id])])->all(),
            pending: $goal->status->isRunning() && $goal->covers($today) ? $results[$primary->id]->pending : 0,
        );
    }

    public function primaryView(): KpiView
    {
        return $this->kpis[$this->primary->id];
    }

    private static function next(Goal $goal, CarbonImmutable $today, ScheduleCalculator $schedule): string
    {
        $dates = $schedule->plannedDates($goal, $today->addDay(), $today->addDays(7));

        return $dates === [] ? 'Sem ação prevista nos próximos dias' : 'Próxima: '.self::DAYS[$dates[0]->dayOfWeekIso - 1];
    }

    /** @return list<array{day: string, date: string, state: string, today: bool}> */
    private static function trail(Goal $goal, Week $week, ScheduleCalculator $schedule): array
    {
        $kind = $goal->versionOn($week->cutoff())->schedule;
        if ($kind === ScheduleKind::None) {
            return [];
        }

        $primary = $goal->primaryKpi();
        $byValue = in_array($primary->method, [KpiMethod::Baseline, KpiMethod::Range], true);
        $done = $byValue
            ? $primary->measurements->whereNull('voided_at')->map(fn ($item): string => $item->measured_on->toDateString())->flip()
            : $goal->occurrences->whereNotNull('completed_at')->map(fn ($item): string => $item->occurs_on->toDateString())->flip();
        $trail = [];

        for ($index = 0; $index < 7; $index++) {
            $date = $week->start->addDays($index);
            $trail[] = [
                'day' => self::DAYS[$index],
                'date' => $date->toDateString(),
                'state' => match (true) {
                    $done->has($date->toDateString()) => 'done',
                    ! $schedule->allowsOn($goal, $date) => 'off',
                    $kind === ScheduleKind::Flexible => 'free',
                    default => 'planned',
                },
                'today' => $date->equalTo($week->today),
            ];
        }

        return $trail;
    }
}
