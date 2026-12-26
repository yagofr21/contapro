<?php

namespace Tests\Feature\Planning;

use App\Enums\Currency;
use App\Models\User;
use App\Modules\Finance\Models\FinancialGoal;
use App\Modules\Planning\Enums\GoalStatus;
use App\Modules\Planning\Enums\InboxStatus;
use App\Modules\Planning\Enums\ScheduleKind;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\GoalType;
use App\Modules\Planning\Models\InboxItem;
use App\Modules\Planning\Models\Measurement;
use App\Modules\Planning\Models\Occurrence;
use App\Modules\Planning\Models\Preference;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Services\RecordService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

class PlanningScreensTest extends PlanningTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->onDay('2027-01-13');
        $this->user = $this->planner();
        $this->actingAs($this->user);
    }

    public function test_exige_login_em_todas_as_telas(): void
    {
        auth()->logout();

        foreach (['', '/trilhas', '/trilhas/1', '/metas/nova', '/metas/1', '/revisao', '/ideias', '/tipos', '/preferencias'] as $path) {
            $this->get('/metas-evolucao'.$path)->assertRedirect('/login');
        }
    }

    public function test_primeiro_acesso_de_uma_conta_existente_cria_o_catalogo_uma_vez(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('planning.today'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Planning/Today')->has('lanes', 0));
        $this->get(route('planning.types.index'))->assertInertia(fn (Assert $page) => $page->has('types', 5));
        $this->assertSame(5, GoalType::query()->whereBelongsTo($user)->count());
    }

    public function test_leva_da_ideia_a_meta_e_mantem_as_outras_na_lista(): void
    {
        $track = $this->track($this->user);
        $this->post(route('planning.inbox.store'), ['text' => "Treinar\nLer\nViajar", 'client_key' => (string) Str::uuid()])->assertSessionHas('success', '3 ideias guardadas.');
        $idea = InboxItem::query()->where('body', 'Treinar')->firstOrFail();
        $this->get(route('planning.goals.create', ['ideia' => $idea->id, 'trilha' => $track->id]))
            ->assertInertia(fn (Assert $page) => $page->where('trackId', $track->id)->where('idea.body', 'Treinar')->has('types', 5));

        $data = $this->form('Frequência', $track, ['inbox_item_id' => $idea->id, 'schedule' => 'flexible', 'times_per_week' => 4]);
        $this->post(route('planning.goals.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('planning.goals.store'), $data);

        $goal = Goal::query()->sole();
        $this->assertSame('Vou treinar musculação 4 vezes por semana', $goal->commitment);
        $this->assertSame($goal->id, $idea->refresh()->goal_id);
        $this->assertSame(2, InboxItem::query()->where('status', InboxStatus::Open)->count());
    }

    public function test_valida_limites_no_campo_certo(): void
    {
        $data = $this->form('Redução', $this->track($this->user));
        $this->post(route('planning.goals.store'), $data)->assertSessionHasErrors(['kpis.0.initial', 'kpis.0.target']);

        $data['kpis'][0] = ['initial' => '180', 'target' => '180'] + $data['kpis'][0];
        $this->post(route('planning.goals.store'), $data)->assertSessionHasErrors('kpis');
        $data['kpis'][0]['target'] = '90';
        $this->post(route('planning.goals.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame(1, Goal::query()->count());
    }

    public function test_conclui_uma_vez_e_desfaz(): void
    {
        $goal = $this->flexibleGoal($this->track($this->user));
        $this->post(route('planning.occurrences.store', $goal->id));
        $this->post(route('planning.occurrences.store', $goal->id))->assertSessionHas('planning_undo');

        $this->get(route('planning.today'))->assertInertia(fn (Assert $page) => $page
            ->where('lanes.0.main.primary.headline', '1 de 4 sessões')->where('lanes.0.main.primary.percent', '25%'));
        $this->assertSame(1, Occurrence::query()->whereNotNull('completed_at')->count());

        $this->delete(route('planning.occurrences.destroy', [$goal->id, '2027-01-13']));
        $this->get(route('planning.today'))->assertInertia(fn (Assert $page) => $page->where('lanes.0.main.primary.headline', '0 de 4 sessões'));
    }

    public function test_registra_uma_vez_e_mostra_o_mesmo_resultado_em_todas_as_telas(): void
    {
        $track = $this->track($this->user);
        $goal = $this->goal($track, 'Acumulação', ['target' => '12000.0000']);
        $data = ['value' => 'abc', 'kind' => 'in', 'date' => '2027-01-13', 'client_key' => (string) Str::uuid()];
        $url = route('planning.measurements.store', $goal->primaryKpi()->id);
        $this->post($url, $data)->assertSessionHasErrors('value');
        $this->post($url, ['value' => '3.000,00'] + $data)->assertSessionHasNoErrors();
        $this->post($url, ['value' => '3.000,00'] + $data);
        $this->assertSame('3000.0000', Measurement::query()->sole()->value);

        $headline = "R$\u{00A0}3.000,00 de R$\u{00A0}12.000,00";
        $paths = [
            route('planning.today') => 'lanes.0.main.primary',
            route('planning.tracks.index') => 'sections.0.main.primary',
            route('planning.tracks.show', $track->id) => 'goals.0.primary',
            route('planning.goals.show', $goal->id) => 'goal.primary',
            route('planning.review', '2027-01-11') => 'tracks.0.goals.0.kpis.0.view',
        ];
        foreach ($paths as $path => $prop) {
            $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->where($prop.'.headline', $headline)->where($prop.'.percent', '25%'));
        }
    }

    public function test_nao_expoe_nem_altera_dados_de_outra_pessoa(): void
    {
        $other = $this->planner();
        $track = $this->track($other);
        $project = $this->goal($track, 'Projeto', data: ['schedule' => ScheduleKind::None, 'milestones' => [['title' => 'Etapa privada', 'weight' => '1', 'due_on' => null]], 'steps' => ['Passo privado']]);
        $savings = $this->goal($track, 'Acumulação', ['target' => '100.0000'], ['title' => 'Meta privada']);
        $item = app(RecordService::class)->measure($savings->primaryKpi(), $this->day('2027-01-13'), '10', (string) Str::uuid());
        $type = GoalType::query()->whereBelongsTo($other)->firstOrFail();
        $before = [Goal::query()->count(), Measurement::query()->count(), Occurrence::query()->count()];

        foreach (['', '/trilhas', '/revisao/2027-01-11', '/ideias', '/tipos'] as $path) {
            $this->get('/metas-evolucao'.$path)->assertOk()->assertDontSee('privada');
        }

        $record = ['value' => '1', 'kind' => 'in', 'date' => '2027-01-13', 'client_key' => (string) Str::uuid()];
        $requests = [
            ['get', route('planning.goals.show', $savings->id), []],
            ['get', route('planning.tracks.show', $track->id), []],
            ['patch', route('planning.tracks.update', $track->id), ['name' => 'X', 'color' => 'rio']],
            ['post', route('planning.tracks.archive', $track->id), []],
            ['patch', route('planning.goals.update', $savings->id), ['title' => 'X', 'commitment' => 'X']],
            ['put', route('planning.goals.status', $savings->id), ['status' => 'archived']],
            ['post', route('planning.goals.prioritize', $savings->id), []],
            ['post', route('planning.occurrences.store', $savings->id), []],
            ['post', route('planning.measurements.store', $savings->primaryKpi()->id), $record],
            ['patch', route('planning.measurements.update', $item->id), ['value' => '9', 'date' => '2027-01-13']],
            ['delete', route('planning.measurements.destroy', $item->id), []],
            ['patch', route('planning.kpis.pin', $savings->primaryKpi()->id), ['pinned' => true]],
            ['patch', route('planning.milestones.update', $project->milestones[0]->id), ['done' => true]],
            ['delete', route('planning.milestones.destroy', $project->milestones[0]->id), []],
            ['patch', route('planning.steps.update', $project->steps[0]->id), ['done' => true]],
            ['delete', route('planning.steps.destroy', $project->steps[0]->id), []],
            ['patch', route('planning.types.toggle', $type->id), ['active' => false]],
        ];
        foreach ($requests as [$method, $url, $data]) {
            $this->call($method, $url, $data)->assertNotFound();
        }

        $this->post(route('planning.goals.store'), $this->form('Frequência', $track))->assertNotFound();
        $this->assertSame($before, [Goal::query()->count(), Measurement::query()->count(), Occurrence::query()->count()]);
        $this->assertSame('10.0000', $item->refresh()->value);
        $this->assertNull($item->voided_at);
    }

    public function test_corrige_remove_e_restaura_um_registro(): void
    {
        $goal = $this->goal($this->track($this->user), 'Acumulação', ['target' => '1000.0000']);
        $item = app(RecordService::class)->measure($goal->primaryKpi(), $this->day('2027-01-12'), '100', (string) Str::uuid());

        $this->patch(route('planning.measurements.update', $item->id), ['value' => '250,50', 'date' => '2027-01-12'])->assertSessionHasNoErrors();
        $this->assertSame('250.5000', $this->measured($goal)->value);
        $this->delete(route('planning.measurements.destroy', $item->id));
        $this->assertSame('0.0000', $this->measured($goal)->value);
        $this->post(route('planning.measurements.restore', $item->id));
        $this->assertSame('250.5000', $this->measured($goal)->value);
    }

    public function test_ajusta_a_agenda_para_a_proxima_semana_e_muda_a_situacao(): void
    {
        $goal = $this->flexibleGoal($this->track($this->user));
        $this->put(route('planning.goals.schedule', $goal->id), ['schedule' => 'flexible', 'weekdays' => [], 'times_per_week' => 3, 'effective' => 'next'])
            ->assertSessionHas('success', 'Agenda nova a partir de 18/01/2027.');
        $this->assertSame('4', $this->measured($goal)->target);

        $this->put(route('planning.goals.status', $goal->id), ['status' => 'maintenance']);
        $this->assertSame(GoalStatus::Maintenance, $goal->refresh()->status);
    }

    public function test_salva_rascunho_fecha_no_domingo_e_preserva_o_resumo(): void
    {
        $goal = $this->flexibleGoal($this->track($this->user));
        app(RecordService::class)->complete($goal, $this->day('2027-01-12'));
        $data = ['answers' => ['worked' => 'Treinar cedo', 'hindered' => null, 'next_step' => ''], 'decisions' => [$goal->id => ['decision' => 'adjust', 'times_per_week' => 3]]];
        $this->put(route('planning.review.draft', '2027-01-11'), $data)->assertSessionHasNoErrors();
        $this->post(route('planning.review.close', '2027-01-11'), $data)->assertSessionHasErrors('close');

        $this->onDay('2027-01-17', '20:00');
        $this->get(route('planning.review'))->assertInertia(fn (Assert $page) => $page->where('answers.worked', 'Treinar cedo')->where('week.can_close', true));
        $this->post(route('planning.review.close', '2027-01-11'), $data)->assertSessionHasNoErrors();
        app(RecordService::class)->complete($goal, $this->day('2027-01-13'));

        $this->get(route('planning.review', '2027-01-11'))->assertInertia(fn (Assert $page) => $page->where('closed', true)
            ->where('tracks.0.goals.0.kpis.0.view.headline', '1 de 4 sessões')->where('tracks.0.goals.0.kpis.0.corrected', '2 de 4 sessões'));
        $this->onDay('2027-01-18');
        $this->get(route('planning.today'))->assertInertia(fn (Assert $page) => $page->where('lanes.0.main.primary.headline', '0 de 3 sessões')->where('dueReview', null));
    }

    public function test_duplica_edita_e_desativa_um_tipo(): void
    {
        $type = GoalType::query()->whereBelongsTo($this->user)->where('name', 'Frequência')->firstOrFail();
        $this->post(route('planning.types.duplicate', $type->id));
        $copy = GoalType::query()->where('name', 'Frequência (cópia)')->firstOrFail();
        $kpis = $copy->kpi_templates;
        $kpis[0]['unit_label'] = 'aulas';
        $data = ['name' => 'Estudo', 'description' => 'Aulas', 'fields' => ['schedule'], 'kpis' => $kpis];

        $this->put(route('planning.types.update', $copy->id), ['name' => 'Frequência'] + $data)->assertSessionHasErrors('name');
        $kpis[0]['method'] = 'financial_balance';
        $this->put(route('planning.types.update', $copy->id), ['kpis' => $kpis] + $data)->assertSessionHasErrors('kpis.0.method');
        $this->put(route('planning.types.update', $copy->id), $data)->assertSessionHasNoErrors();
        $this->patch(route('planning.types.toggle', $type->id), ['active' => false]);

        $this->assertSame('aulas', $copy->refresh()->kpi_templates[0]['unit_label']);
        $this->assertFalse($type->refresh()->is_active);
    }

    public function test_salva_preferencias_e_anuncia_a_proxima_revisao(): void
    {
        $this->track($this->user);
        $this->get(route('planning.tracks.index'))->assertInertia(fn (Assert $page) => $page->where('nextReview', 'domingo, 17/01 às 19:00'));
        $this->put(route('planning.preferences.update'), ['review_day' => 'terça', 'review_time' => '8h', 'review_reminder' => true])->assertSessionHasErrors(['review_day', 'review_time']);
        $this->put(route('planning.preferences.update'), ['review_day' => 'monday', 'review_time' => '08:00', 'review_reminder' => false])->assertSessionHasNoErrors();

        $this->assertFalse(Preference::for($this->user)->review_reminder);
        $this->get(route('planning.tracks.index'))->assertInertia(fn (Assert $page) => $page->where('nextReview', 'segunda, 18/01 às 08:00'));
    }

    public function test_numero_de_consultas_nao_cresce_com_as_metas(): void
    {
        $track = $this->track($this->user);
        $source = FinancialGoal::factory()->for($this->user)->create(['account_id' => null, 'currency' => Currency::BRL]);
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('planning.today'))->assertOk();

            return count(DB::getQueryLog());
        };
        $this->goal($track, 'Acumulação', ['financial_goal_id' => $source->id]);
        $few = $count();
        foreach (range(1, 6) as $index) {
            $this->goal($track, 'Acumulação', ['financial_goal_id' => $source->id], ['priority' => false]);
        }

        $this->assertSame($few, $count());
    }

    public function test_excluir_a_conta_remove_todo_o_planejamento(): void
    {
        $goal = $this->goal($this->track($this->user), 'Acumulação', ['target' => '100.0000'], ['steps' => ['Passo']]);
        app(RecordService::class)->measure($goal->primaryKpi(), $this->day('2027-01-13'), '10', (string) Str::uuid());

        $this->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame([0, 0, 0], [Track::query()->count(), Goal::query()->count(), Measurement::query()->count()]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function form(string $type, Track $track, array $changes = []): array
    {
        $model = GoalType::query()->whereBelongsTo($this->user)->where('name', $type)->firstOrFail();

        return $changes + [
            'client_key' => (string) Str::uuid(), 'track_id' => $track->id, 'type_id' => $model->id,
            'title' => 'Treinar', 'verb' => 'treinar', 'action' => 'musculação', 'when' => '4 vezes por semana', 'steps' => '',
            'kpis' => $model->kpi_templates, 'milestones' => [], 'starts_on' => '2027-01-13', 'ends_on' => '2027-12-31',
            'schedule' => 'weekdays', 'weekdays' => [1, 2, 3, 4, 5, 6, 7], 'times_per_week' => null, 'make_priority' => true,
        ];
    }
}
