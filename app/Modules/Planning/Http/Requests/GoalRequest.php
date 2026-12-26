<?php

namespace App\Modules\Planning\Http\Requests;

use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Services\GoalData;
use App\Modules\Planning\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class GoalRequest extends FormRequest
{
    use ValidatesKpis;

    private const array LIMITS = ['target', 'initial', 'range_min', 'range_max'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_key' => ['required', 'uuid'],
            'track_id' => ['required', 'integer'],
            'type_id' => ['required', 'integer'],
            'inbox_item_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:120'],
            'verb' => ['required', 'string', 'max:40'],
            'action' => ['required', 'string', 'max:120'],
            'when' => ['required', 'string', 'max:80'],
            'steps' => ['nullable', 'string', 'max:2500'],
            'kpis.*.target' => ['nullable', 'string', 'max:30'],
            'kpis.*.initial' => ['nullable', 'string', 'max:30'],
            'kpis.*.range_min' => ['nullable', 'string', 'max:30'],
            'kpis.*.range_max' => ['nullable', 'string', 'max:30'],
            'kpis.*.financial_goal_id' => ['nullable', 'integer'],
            'milestones' => ['present', 'array', 'list', 'max:30'],
            'milestones.*.title' => ['nullable', 'string', 'max:120'],
            'milestones.*.weight' => ['nullable', 'string', 'max:12'],
            'milestones.*.due_on' => ['nullable', 'date_format:Y-m-d'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d'],
            'schedule' => ['required', Rule::enum(ScheduleKind::class)],
            'weekdays' => ['present', 'array', 'list', 'required_if:schedule,weekdays'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'times_per_week' => ['nullable', 'required_if:schedule,flexible', 'integer', 'between:1,7'],
            'make_priority' => ['required', 'boolean'],
        ] + $this->kpiRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['track_id.required' => 'Escolha uma trilha ativa.', 'type_id.required' => 'Escolha um tipo de meta.', 'weekdays.required_if' => 'Marque ao menos um dia da semana.', 'times_per_week.*' => 'Informe de 1 a 7 vezes por semana.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'título', 'verb' => 'verbo', 'action' => 'ação', 'when' => 'frequência ou prazo', 'steps' => 'passos', 'starts_on' => 'início', 'ends_on' => 'fim',
            'milestones.*.title' => 'nome da etapa', 'milestones.*.weight' => 'peso', 'milestones.*.due_on' => 'prazo',
        ] + $this->kpiAttributes();
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $lines = $this->stepLines();
            if (count($lines) > 20 || array_filter($lines, fn (string $line): bool => mb_strlen($line) > 120) !== []) {
                $validator->errors()->add('steps', 'Use até 20 passos, com no máximo 120 caracteres cada.');
            }

            foreach ($this->input('kpis') as $index => $kpi) {
                $linked = ($kpi['financial_goal_id'] ?? null) !== null;
                $required = match (KpiMethod::from($kpi['method'])) {
                    KpiMethod::Sum => $kpi['is_primary'] && ! $linked ? ['target'] : [],
                    KpiMethod::Baseline => ['initial', 'target'],
                    KpiMethod::Range => ['range_min', 'range_max'],
                    default => [],
                };
                foreach (self::LIMITS as $field) {
                    if (in_array($field, $required, true) || trim((string) ($kpi[$field] ?? '')) !== '') {
                        $this->parse($validator, $kpi[$field] ?? '', "kpis.$index.$field");
                    }
                }
            }

            foreach ($this->filledMilestones() as $index => $milestone) {
                $weight = $this->parse($validator, $milestone['weight'] ?? '', "milestones.$index.weight");
                if ($weight !== null && (Decimal::of($weight)->compare(0) <= 0 || Decimal::of($weight)->compare(999999) > 0)) {
                    $validator->errors()->add("milestones.$index.weight", 'Informe um peso maior que zero.');
                }
            }
        }];
    }

    public function goalData(): GoalData
    {
        $schedule = ScheduleKind::from($this->validated('schedule'));

        return new GoalData(
            title: trim($this->validated('title')),
            commitment: implode(' ', ['Vou', ...array_map(trim(...), [$this->validated('verb'), $this->validated('action'), $this->validated('when')])]),
            startsOn: CarbonImmutable::parse($this->validated('starts_on')),
            endsOn: CarbonImmutable::parse($this->validated('ends_on')),
            schedule: $schedule,
            weekdays: $schedule === ScheduleKind::Weekdays ? array_values(array_unique(array_map(intval(...), $this->validated('weekdays')))) : [],
            timesPerWeek: $schedule === ScheduleKind::Flexible ? (int) $this->validated('times_per_week') : null,
            kpis: array_map(function (array $kpi): array {
                foreach (self::LIMITS as $field) {
                    $kpi[$field] = trim((string) ($kpi[$field] ?? '')) === '' ? null : Decimal::parse($kpi[$field]);
                }

                return $kpi;
            }, $this->normalizedKpis([...self::LIMITS, 'financial_goal_id'])),
            clientKey: $this->validated('client_key'),
            steps: $this->stepLines(),
            milestones: array_values(array_map(fn (array $item): array => [
                'title' => trim($item['title']), 'weight' => Decimal::parse($item['weight']), 'due_on' => ($item['due_on'] ?? null) ?: null,
            ], $this->filledMilestones())),
            makePriority: $this->boolean('make_priority'),
            inboxItemId: $this->validated('inbox_item_id'),
        );
    }

    /** @return list<string> */
    private function stepLines(): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R/u', (string) $this->input('steps')) ?: []), fn (string $line): bool => $line !== ''));
    }

    /** @return array<int, array<string, mixed>> */
    private function filledMilestones(): array
    {
        return array_filter($this->input('milestones'), fn (array $item): bool => trim((string) ($item['title'] ?? '')) !== '');
    }

    private function parse(Validator $validator, mixed $value, string $field): ?string
    {
        try {
            return Decimal::parse((string) $value);
        } catch (InvalidArgumentException $exception) {
            $validator->errors()->add($field, $exception->getMessage());

            return null;
        }
    }
}
