<?php

namespace Tests\Feature\Planning;

use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\GoalType;
use App\Modules\Planning\Models\Measurement;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Services\GoalService;
use App\Modules\Planning\Services\RecordService;
use App\Modules\Planning\Services\TypeCatalog;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;

class KpiCalculationTest extends PlanningTestCase
{
    private Track $track;

    private RecordService $records;

    protected function setUp(): void
    {
        parent::setUp();

        $this->onDay('2027-01-13'); // quarta-feira
        $this->track = $this->track($this->planner());
        $this->records = app(RecordService::class);
    }

    public function test_mede_frequencia_ignora_reenvio_e_recalcula_ao_desfazer(): void
    {
        $goal = $this->flexibleGoal($this->track);
        $this->records->complete($goal, $this->day('2027-01-11'));
        $this->records->complete($goal, $this->day('2027-01-13'));
        expect($this->measured($goal)->ratio)->toBe('50.00');

        $this->records->complete($goal, $this->day('2027-01-13'));
        expect($this->measured($goal)->value)->toBe('2')->and($this->measured($goal)->ratio)->toBe('50.00');

        $this->records->undo($goal, $this->day('2027-01-13'));
        expect($this->measured($goal)->ratio)->toBe('25.00');

        $this->records->complete($goal, $this->day('2027-01-13'));
        app(GoalService::class)->changeSchedule($goal, ScheduleKind::Flexible, [], 3, $this->day('2027-01-18'));
        $this->onDay('2027-01-20');

        expect($this->measured($goal, '2027-01-11')->toArray())->toMatchArray(['value' => '2', 'target' => '4'])
            ->and($this->measured($goal)->toArray())->toMatchArray(['value' => '0', 'target' => '3']);
    }

    public function test_nao_rotula_frequencia_flexivel_com_ritmo_esperado(): void
    {
        $this->onDay('2027-01-11');
        expect($this->measured($this->flexibleGoal($this->track))->pace)->toBeNull();
    }

    public function test_mostra_execucao_parcial_de_leitura_sem_inventar_livros_concluidos(): void
    {
        $books = ['name' => 'Livros concluídos', 'method' => 'sum', 'role' => 'result', 'unit' => 'count', 'unit_label' => 'livros', 'period' => 'goal', 'is_primary' => false, 'target' => '12.0000'];
        $type = GoalType::query()->where('user_id', $this->track->user_id)->where('name', 'Frequência')->first();
        $goal = $this->goal($this->track, 'Frequência', data: ['schedule' => ScheduleKind::Flexible, 'weekdays' => [], 'times_per_week' => 5, 'kpis' => [$type->kpi_templates[0], $books]]);
        foreach (['2027-01-11', '2027-01-12', '2027-01-13'] as $date) {
            $this->records->complete($goal, $this->day($date));
        }

        expect($this->measured($goal)->toArray())->toMatchArray(['value' => '3', 'target' => '5', 'ratio' => '60.00'])
            ->and($this->measured($goal, kpiName: 'Livros concluídos')->value)->toBe('0.0000');

        $this->records->measure($goal->kpis->firstWhere('name', 'Livros concluídos'), $this->day('2027-01-13'), '1', (string) Str::uuid());
        expect($this->measured($goal, kpiName: 'Livros concluídos')->value)->toBe('1.0000')->and($this->measured($goal)->ratio)->toBe('60.00');
    }

    public function test_passos_curtos_nao_multiplicam_a_sessao(): void
    {
        $goal = $this->goal($this->track, 'Frequência', data: ['steps' => ['Separar roupa', 'Ir à academia']]);
        $goal->steps->each(fn ($step) => $this->records->toggleStep($step->load('goal.versions'), true, $this->day('2027-01-13')));
        expect($this->measured($goal)->value)->toBe('0');

        $this->records->complete($goal, $this->day('2027-01-13'));
        expect($this->measured($goal)->value)->toBe('1');
    }

    public function test_acumula_valor_liquido_e_sugere_o_restante_por_mes(): void
    {
        $this->onDay('2027-04-10');
        $goal = $this->goal($this->track, 'Acumulação', ['target' => '12000.0000'], ['schedule' => ScheduleKind::None]);
        $this->measure($goal, '2027-02-01', '3500');
        $this->measure($goal, '2027-03-01', '-500');

        expect($this->measured($goal)->toArray())->toMatchArray(['value' => '3000.0000', 'ratio' => '25.00'])
            ->and($this->measured($goal, kpiName: 'Valor restante por mês')->toArray())->toMatchArray(['value' => '1000.0000', 'expected' => 9]);
    }

    public function test_concluir_uma_acao_nao_altera_o_valor_acumulado(): void
    {
        $goal = $this->goal($this->track, 'Acumulação', ['target' => '12000.0000']);
        $this->measure($goal, '2027-01-12', '3000');
        $this->records->complete($goal, $this->day('2027-01-13'));

        expect($this->measured($goal)->ratio)->toBe('25.00');
    }

    /** @return list<array<int, mixed>> */
    public static function provideMostraAcumulacaoAcimaDe(): array
    {
        return [['1500', '150.00', 100.0], ['-100', '-10.00', 0.0]];
    }

    #[DataProvider('provideMostraAcumulacaoAcimaDe')]
    public function test_mostra_acumulacao_acima_de_100_e_abaixo_de_zero_limitando_so_a_barra(string $value, string $ratio, float $bar): void
    {
        $goal = $this->goal($this->track, 'Acumulação', ['target' => '1000.0000']);
        $this->measure($goal, '2027-01-12', $value);

        expect($this->measured($goal)->toArray())->toMatchArray(['ratio' => $ratio])->and($this->measured($goal)->barWidth())->toBe($bar);
    }

    /** @return list<array<int, mixed>> */
    public static function provideComparaRitmoSoQuando(): array
    {
        return [['none', null], ['monthly', '1000.0000'], ['linear', '1019.1781']];
    }

    #[DataProvider('provideComparaRitmoSoQuando')]
    public function test_compara_ritmo_so_quando_ha_distribuicao_definida(string $distribution, ?string $pace): void
    {
        $this->onDay('2027-02-01');
        $goal = $this->goal($this->track, 'Acumulação', ['target' => '12000.0000', 'distribution' => $distribution], ['schedule' => ScheduleKind::None]);

        expect($this->measured($goal)->pace)->toBe($pace);
    }

    public function test_mede_reducao_a_partir_da_linha_de_base(): void
    {
        $goal = $this->goal($this->track, 'Redução', ['initial' => '180.0000', 'target' => '90.0000']);
        expect($this->measured($goal)->toArray())->toMatchArray(['value' => null, 'ratio' => null]);

        $this->measure($goal, '2027-01-11', '140');
        $this->measure($goal, '2027-01-12', '130');
        expect($this->measured($goal)->toArray())->toMatchArray(['value' => '135.0000', 'ratio' => '50.00', 'measured' => 2]);

        $this->measure($goal, '2027-01-13', '270');
        expect($this->measured($goal)->ratio)->toBe('0.00');
    }

    public function test_recusa_alvo_igual_ao_valor_inicial(): void
    {
        $this->expectException(ValidationException::class);

        $this->goal($this->track, 'Redução', ['initial' => '90.0000', 'target' => '90.0000']);
    }

    public function test_mede_projeto_pelo_peso_das_etapas(): void
    {
        $goal = $this->goal($this->track, 'Projeto', data: ['schedule' => ScheduleKind::None, 'milestones' => [
            ['title' => 'Protótipo', 'weight' => '2', 'due_on' => '2027-01-10'],
            ['title' => 'Publicação', 'weight' => '3', 'due_on' => '2027-01-12'],
        ]]);
        $this->records->toggleMilestone($goal->milestones[0]->load('goal.user'), true, $this->day('2027-01-13'));

        expect($this->measured($goal)->toArray())->toMatchArray(['ratio' => '40.00', 'pace' => '5.0000'])
            ->and($this->measured($goal, kpiName: 'Etapas vencidas')->value)->toBe('1');
    }

    public function test_conta_manutencao_sobre_dias_encerrados_e_separa_cobertura_e_pendencias(): void
    {
        $goal = $this->goal($this->track, 'Manutenção', ['range_min' => '20.0000', 'range_max' => '40.0000']);
        foreach (['2027-01-04' => '20', '2027-01-05' => '40', '2027-01-06' => '30', '2027-01-07' => '25', '2027-01-08' => '35', '2027-01-09' => '50'] as $date => $value) {
            $this->measure($goal, $date, $value);
        }

        expect($this->measured($goal, '2027-01-04')->toArray())->toMatchArray(['value' => '5', 'target' => '7', 'ratio' => '71.43', 'measured' => 6, 'expected' => 7, 'pending' => 1]);
    }

    public function test_nao_conta_o_dia_de_hoje_como_pendente_na_manutencao(): void
    {
        $this->onDay('2027-01-11');
        $goal = $this->goal($this->track, 'Manutenção', ['range_min' => '20.0000', 'range_max' => '40.0000']);

        expect($this->measured($goal)->toArray())->toMatchArray(['value' => null, 'pending' => 0]);
    }

    public function test_gera_acoes_apenas_em_dias_programados_e_dentro_da_vigencia(): void
    {
        $goal = $this->goal($this->track, 'Frequência', data: ['weekdays' => [1, 3, 5], 'starts_on' => '2027-01-12']);
        expect($this->measured($goal)->target)->toBe('2');

        expect(fn () => $this->records->complete($goal, $this->day('2027-01-12')))->toThrow(ValidationException::class);
        expect(fn () => $this->records->complete($goal, $this->day('2027-01-11')))->toThrow(ValidationException::class);
        expect(fn () => $this->records->complete($goal, $this->day('2027-01-15')))->toThrow(ValidationException::class);
    }

    public function test_a_pausa_vale_a_partir_da_data_e_preserva_o_que_ja_foi_previsto(): void
    {
        $goal = $this->goal($this->track, 'Frequência');
        app(GoalService::class)->setPaused($goal, true, $this->day('2027-01-14'));
        expect($this->measured($goal)->target)->toBe('3')->and($this->measured($goal, '2027-01-04')->target)->toBe('7');

        $this->onDay('2027-01-15');
        app(GoalService::class)->setPaused($this->reload($goal), false, $this->day('2027-01-16'));
        expect($this->measured($goal)->target)->toBe('5');
    }

    public function test_meta_concluida_deixa_de_gerar_dias_previstos(): void
    {
        $goal = $this->goal($this->track, 'Frequência');
        app(GoalService::class)->setStatus($goal, GoalStatus::Completed, $this->day('2027-01-13'));

        expect($this->measured($goal)->target)->toBe('3')->and($this->track->refresh()->priorityGoalIdOn($this->day('2027-01-13')))->toBeNull();
    }

    public function test_bloqueia_registro_manual_em_indicador_calculado(): void
    {
        $this->expectException(ValidationException::class);

        $goal = $this->goal($this->track, 'Acumulação', ['target' => '1000.0000']);
        $this->records->measure($goal->kpis->firstWhere('is_primary', false), $this->day('2027-01-13'), '10', (string) Str::uuid());
    }

    public function test_nao_duplica_uma_medicao_reenviada(): void
    {
        $goal = $this->goal($this->track, 'Acumulação', ['target' => '1000.0000']);
        $key = (string) Str::uuid();
        $first = $this->records->measure($goal->primaryKpi(), $this->day('2027-01-13'), '100', $key);
        $second = $this->records->measure($goal->primaryKpi(), $this->day('2027-01-13'), '100', $key);

        expect($second->id)->toBe($first->id)->and($this->measured($goal)->value)->toBe('100.0000');
    }

    public function test_alterar_o_tipo_nao_muda_metas_ja_cadastradas(): void
    {
        $goal = $this->flexibleGoal($this->track);
        $type = $goal->type;
        app(TypeCatalog::class)->update($type, ['name' => 'Hábito', 'description' => 'Outro', 'fields' => ['schedule'], 'kpi_templates' => [[...$type->kpi_templates[0], 'name' => 'Outro nome']]]);

        expect($this->reload($goal)->typeName())->toBe('Frequência')->and($this->reload($goal)->primaryKpi()->name)->toBe('Sessões realizadas')
            ->and($type->refresh()->version)->toBe(2);
    }

    public function test_soma_complementar_sem_alvo_e_sem_registros_fica_sem_dados(): void
    {
        $goal = $this->flexibleGoal($this->track);
        expect($this->measured($goal, kpiName: 'Minutos registrados')->hasData())->toBeFalse();

        $this->records->measure($goal->kpis->firstWhere('name', 'Minutos registrados'), $this->day('2027-01-13'), '45', (string) Str::uuid());
        expect($this->measured($goal, kpiName: 'Minutos registrados')->value)->toBe('45.0000');
    }

    private function measure(Goal $goal, string $date, string $value): Measurement
    {
        return $this->records->measure($goal->primaryKpi(), $this->day($date), $value, (string) Str::uuid());
    }
}
