<?php

namespace Tests\Feature\Planning;

use App\Models\User;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\GoalType;
use App\Modules\Planning\Models\Preference;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Progress\GoalProgress;
use App\Modules\Planning\Progress\KpiResult;
use App\Modules\Planning\Progress\Week;
use App\Modules\Planning\Services\GoalData;
use App\Modules\Planning\Services\GoalService;
use App\Modules\Planning\Services\TrackService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class PlanningTestCase extends TestCase
{
    use RefreshDatabase;

    protected function planner(): User
    {
        $user = User::factory()->create();
        Preference::for($user);

        return $user->refresh();
    }

    protected function track(User $user, string $name = 'Saúde', int $year = 2027): Track
    {
        return app(TrackService::class)->create($user, $year, $name, 'rio');
    }

    /**
     * Cria uma meta real a partir de um tipo do catálogo.
     *
     * @param  array<string, mixed>  $kpi  limites do indicador principal
     * @param  array<string, mixed>  $data
     */
    protected function goal(Track $track, string $type, array $kpi = [], array $data = []): Goal
    {
        $model = GoalType::query()->where('user_id', $track->user_id)->where('name', $type)->firstOrFail();
        $kpis = $data['kpis'] ?? array_map(fn (array $item): array => $item['is_primary'] ? [...$item, ...$kpi] : $item, $model->kpi_templates);

        $goal = app(GoalService::class)->create($track, $model, new GoalData(
            title: $data['title'] ?? 'Meta de '.$type,
            commitment: 'Vou cumprir a meta',
            startsOn: $this->day($data['starts_on'] ?? '2027-01-01'),
            endsOn: $this->day($data['ends_on'] ?? '2027-12-31'),
            schedule: $data['schedule'] ?? ScheduleKind::Weekdays,
            weekdays: $data['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7],
            timesPerWeek: $data['times_per_week'] ?? null,
            kpis: $kpis,
            clientKey: $data['client_key'] ?? (string) Str::uuid(),
            steps: $data['steps'] ?? [],
            milestones: $data['milestones'] ?? [],
            makePriority: $data['priority'] ?? true,
            inboxItemId: $data['inbox_item_id'] ?? null,
        ));

        return $this->reload($goal);
    }

    protected function flexibleGoal(Track $track, int $times = 4): Goal
    {
        return $this->goal($track, 'Frequência', data: ['schedule' => ScheduleKind::Flexible, 'weekdays' => [], 'times_per_week' => $times]);
    }

    protected function reload(Goal $goal): Goal
    {
        return Goal::query()->with(GoalProgress::RELATIONS)->findOrFail($goal->id);
    }

    protected function day(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date);
    }

    /** Congela o relógio ao meio-dia de São Paulo. */
    protected function onDay(string $date, string $time = '12:00'): void
    {
        $this->travelTo(CarbonImmutable::parse($date.' '.$time, 'America/Sao_Paulo'));
    }

    protected function measured(Goal $goal, ?string $weekOf = null, ?string $kpiName = null): KpiResult
    {
        $goal = $this->reload($goal);
        $today = $goal->user->today();
        $kpi = $kpiName === null ? $goal->primaryKpi() : $goal->kpis->firstOrFail('name', $kpiName);

        $progress = app(GoalProgress::class);
        $week = new Week($weekOf === null ? $today : $this->day($weekOf), $today);

        return $progress->results($goal, $week, $progress->balances($goal->user, [$goal], $week))[$kpi->id];
    }
}
