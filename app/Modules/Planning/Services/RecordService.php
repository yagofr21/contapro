<?php

namespace App\Modules\Planning\Services;

use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\GoalStep;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Models\Measurement;
use App\Modules\Planning\Models\Milestone;
use App\Modules\Planning\Models\Occurrence;
use App\Modules\Planning\Models\StepCheck;
use App\Modules\Planning\Progress\ScheduleCalculator;
use App\Modules\Planning\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registros de execução e de resultado. Um nunca cria o outro.
 */
final class RecordService
{
    public function __construct(private readonly ScheduleCalculator $schedule) {}

    /** Conclui a ação do dia. Reenviar não conta de novo. */
    public function complete(Goal $goal, CarbonImmutable $date): void
    {
        $this->assertDate($goal, $date);

        if (! $this->schedule->acceptsActionOn($goal, $date)) {
            throw ValidationException::withMessages(['date' => 'Esta ação não está prevista para '.$date->format('d/m').'.']);
        }

        DB::transaction(function () use ($goal, $date): void {
            $occurrence = Occurrence::query()->createOrFirst(['goal_id' => $goal->id, 'occurs_on' => $date], ['completed_at' => now()]);
            if ($occurrence->completed_at === null) {
                $occurrence->update(['completed_at' => now()]);
            }
        }, 3);
    }

    public function undo(Goal $goal, CarbonImmutable $date): void
    {
        Occurrence::query()->where('goal_id', $goal->id)->where('occurs_on', $date)->update(['completed_at' => null]);
    }

    public function measure(Kpi $kpi, CarbonImmutable $date, string $value, string $clientKey, ?string $note = null): Measurement
    {
        $this->assertDate($kpi->goal, $date);

        if (! $kpi->method->acceptsMeasurements()) {
            throw ValidationException::withMessages(['value' => 'Este indicador é calculado e não aceita registro manual.']);
        }

        $this->assertValue($kpi, $value);

        return Measurement::query()->createOrFirst(
            ['kpi_id' => $kpi->id, 'client_key' => $clientKey],
            ['measured_on' => $date, 'value' => $value, 'note' => $note],
        );
    }

    public function correct(Measurement $measurement, CarbonImmutable $date, string $value): void
    {
        $this->assertDate($measurement->kpi->goal, $date);
        $this->assertValue($measurement->kpi, $value);
        $measurement->update(['measured_on' => $date, 'value' => $value]);
    }

    public function void(Measurement $measurement, bool $voided = true): void
    {
        $measurement->update(['voided_at' => $voided ? now() : null]);
    }

    public function toggleMilestone(Milestone $milestone, bool $done, CarbonImmutable $date): void
    {
        if ($done) {
            $this->assertDate($milestone->goal, $date);
        }

        $milestone->update(['completed_on' => $done ? $date : null]);
    }

    public function toggleStep(GoalStep $step, bool $done, CarbonImmutable $date): void
    {
        $date = $this->stepDate($step->goal, $date);

        if ($done) {
            StepCheck::query()->createOrFirst(['goal_step_id' => $step->id, 'checked_on' => $date]);
        } else {
            $step->checks()->where('checked_on', $date)->delete();
        }
    }

    /** Com agenda, os passos recomeçam a cada dia. Sem agenda, ficam marcados até o fim da meta. */
    public function stepDate(Goal $goal, CarbonImmutable $date): CarbonImmutable
    {
        return $goal->versionOn($date)->schedule === ScheduleKind::None ? $goal->starts_on : $date;
    }

    private function assertDate(Goal $goal, CarbonImmutable $date): void
    {
        if ($date > $goal->user->today()) {
            throw ValidationException::withMessages(['date' => 'Escolha hoje ou uma data passada.']);
        }

        if (! $goal->covers($date)) {
            throw ValidationException::withMessages(['date' => 'A data precisa estar entre '.$goal->starts_on->format('d/m/Y').' e '.$goal->ends_on->format('d/m/Y').'.']);
        }
    }

    private function assertValue(Kpi $kpi, string $value): void
    {
        $number = Decimal::of($value);

        if ($kpi->method === KpiMethod::Sum ? $number->compare(0) === 0 : $number->compare(0) < 0) {
            throw ValidationException::withMessages(['value' => $kpi->method === KpiMethod::Sum ? 'Informe um valor diferente de zero.' : 'Informe um valor igual ou maior que zero.']);
        }
    }
}
