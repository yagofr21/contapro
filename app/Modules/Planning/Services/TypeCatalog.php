<?php

namespace App\Modules\Planning\Services;

use App\Models\User;
use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Models\GoalType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Catálogo de tipos de meta. Cada pessoa tem a própria cópia editável.
 */
final class TypeCatalog
{
    /** Campos opcionais que um tipo pode ligar no cadastro. */
    public const array FIELDS = [
        'schedule' => 'Agenda semanal',
        'steps' => 'Passos curtos da ação',
        'milestones' => 'Etapas com peso e prazo',
    ];

    public function installDefaults(User $user): void
    {
        foreach (self::defaults() as $type) {
            GoalType::query()->firstOrCreate(['user_id' => $user->id, 'name' => $type['name']], $type);
        }
    }

    public function duplicate(GoalType $type): GoalType
    {
        $base = mb_substr($type->name, 0, 45).' (cópia';
        $number = 1;
        do {
            $name = $base.($number === 1 ? ')' : ' '.$number.')');
            $number++;
        } while (GoalType::query()->where('user_id', $type->user_id)->where('name', $name)->exists());

        return GoalType::query()->create([
            'user_id' => $type->user_id,
            'copied_from_id' => $type->id,
            'name' => $name,
            'description' => $type->description,
            'fields' => $type->fields,
            'kpi_templates' => $type->kpi_templates,
        ]);
    }

    /**
     * Altera o modelo. As metas guardam a própria cópia e não mudam.
     *
     * @param  array{name: string, description: string, fields: list<string>, kpi_templates: list<array<string, mixed>>}  $data
     */
    public function update(GoalType $type, array $data): void
    {
        self::assertTemplates($data['kpi_templates']);
        DB::transaction(function () use ($type, $data): void {
            $locked = GoalType::query()->lockForUpdate()->findOrFail($type->id);
            $locked->update($data + ['version' => $locked->version + 1]);
        }, 3);
    }

    /** @param list<array<string, mixed>> $templates */
    public static function assertTemplates(array $templates): void
    {
        $primary = array_values(array_filter($templates, fn (array $kpi): bool => (bool) $kpi['is_primary']));

        if (count($primary) !== 1) {
            throw ValidationException::withMessages(['kpis' => 'Escolha exatamente um indicador principal.']);
        }

        $method = KpiMethod::from($primary[0]['method']);

        if (! $method->canBePrimary()) {
            throw ValidationException::withMessages(['kpis' => '“'.$method->label().'” não pode ser o indicador principal.']);
        }

        foreach ($templates as $kpi) {
            $required = KpiMethod::from($kpi['method'])->requiresPrimary();
            if ($required !== null && ! in_array($method, $required, true)) {
                throw ValidationException::withMessages(['kpis' => '“'.KpiMethod::from($kpi['method'])->label().'” não funciona com o indicador principal escolhido.']);
            }
        }
    }

    /** @return array<string, mixed> */
    public static function kpi(string $name, KpiMethod $method, string $role, string $unit, string $label, string $period, bool $primary = false, string $day = 'last', ?string $currency = null, string $distribution = 'none'): array
    {
        return [
            'name' => $name, 'method' => $method->value, 'role' => $role, 'unit' => $unit, 'unit_label' => $label,
            'period' => $period, 'is_primary' => $primary, 'day_aggregation' => $day, 'aggregation' => 'average',
            'currency' => $currency, 'distribution' => $distribution,
        ];
    }

    /** @return list<array{name: string, description: string, fields: list<string>, kpi_templates: list<array<string, mixed>>}> */
    public static function defaults(): array
    {
        return [
            [
                'name' => 'Frequência', 'description' => 'Repetir uma ação toda semana. Ex.: Vou treinar 4 vezes por semana.',
                'fields' => ['schedule', 'steps'],
                'kpi_templates' => [
                    self::kpi('Sessões realizadas', KpiMethod::Occurrences, 'execution', 'count', 'sessões', 'week', true),
                    self::kpi('Minutos registrados', KpiMethod::Sum, 'result', 'minutes', 'min', 'week'),
                ],
            ],
            [
                'name' => 'Acumulação', 'description' => 'Juntar um total até o prazo. Ex.: Vou guardar R$ 12.000 no ano.',
                'fields' => ['steps', 'schedule'],
                'kpi_templates' => [
                    self::kpi('Aportes líquidos', KpiMethod::Sum, 'result', 'currency', 'reais', 'goal', true, currency: 'BRL', distribution: 'linear'),
                    self::kpi('Valor restante por mês', KpiMethod::RemainingPerMonth, 'result', 'currency', 'por mês', 'goal', currency: 'BRL'),
                ],
            ],
            [
                'name' => 'Projeto', 'description' => 'Concluir etapas até entregar algo. Ex.: Vou publicar um sistema até junho.',
                'fields' => ['milestones', 'steps'],
                'kpi_templates' => [
                    self::kpi('Avanço das etapas', KpiMethod::Milestones, 'result', 'decimal', 'de peso', 'goal', true),
                    self::kpi('Etapas vencidas', KpiMethod::OverdueMilestones, 'execution', 'count', 'etapas', 'goal'),
                ],
            ],
            [
                'name' => 'Redução', 'description' => 'Sair de um valor inicial até um alvo. Ex.: Vou reduzir o celular de 180 para 90 minutos por dia.',
                'fields' => ['schedule', 'steps'],
                'kpi_templates' => [
                    self::kpi('Média semanal', KpiMethod::Baseline, 'result', 'minutes', 'min', 'week', true),
                    self::kpi('Dias medidos', KpiMethod::MeasuredDays, 'execution', 'count', 'dias', 'week'),
                ],
            ],
            [
                'name' => 'Manutenção', 'description' => 'Ficar dentro de uma faixa. Ex.: Vou manter a leitura entre 20 e 40 minutos por dia.',
                'fields' => ['schedule', 'steps'],
                'kpi_templates' => [
                    self::kpi('Dias na faixa', KpiMethod::Range, 'result', 'minutes', 'min', 'week', true, 'sum'),
                    self::kpi('Média registrada', KpiMethod::Average, 'result', 'minutes', 'min', 'week'),
                ],
            ],
        ];
    }
}
