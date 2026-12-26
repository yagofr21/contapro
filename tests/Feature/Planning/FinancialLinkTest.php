<?php

namespace Tests\Feature\Planning;

use App\Enums\Currency;
use App\Models\User;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\FinancialGoal;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Planning\Models\Goal;
use App\Modules\Planning\Models\Track;
use App\Modules\Planning\Progress\Week;
use App\Modules\Planning\Services\GoalService;
use App\Modules\Planning\Services\RecordService;
use App\Modules\Planning\Services\ReviewService;
use App\Modules\Planning\Support\KpiView;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

class FinancialLinkTest extends PlanningTestCase
{
    private User $user;

    private Track $track;

    private FinancialAccount $account;

    private FinancialGoal $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->onDay('2027-01-13');
        $this->user = $this->planner();
        $this->track = $this->track($this->user);
        $this->account = FinancialAccount::factory()->for($this->user)->create(['name' => 'Reserva', 'currency' => Currency::BRL, 'initial_balance' => '3000.0000']);
        $this->source = FinancialGoal::factory()->for($this->user)->create(['name' => 'Emergência', 'account_id' => $this->account->id, 'currency' => Currency::BRL, 'target_amount' => '12000.0000']);
    }

    public function test_usa_o_saldo_original_e_acao_concluida_nao_muda_o_resultado(): void
    {
        $goal = $this->linked();
        $this->assertSame(['3000.0000', '12000.0000', '25.00'], [$this->measured($goal)->value, $this->measured($goal)->target, $this->measured($goal)->ratio]);
        $this->assertSame('750.0000', $this->measured($goal, kpiName: 'Valor restante por mês')->value);

        $transactions = Transaction::query()->count();
        app(RecordService::class)->complete($goal, $this->day('2027-01-13'));

        $this->assertSame('25.00', $this->measured($goal)->ratio);
        $this->assertSame($transactions, Transaction::query()->count());
    }

    public function test_mostra_fonte_moeda_e_data_de_referencia(): void
    {
        $goal = $this->linked();

        $this->get(route('planning.goals.show', $goal->id))->assertInertia(fn (Assert $page) => $page
            ->where('goal.primary.notes', ["Faltam R$\u{00A0}9.000,00", 'Saldo em 13/01/2027, em BRL', 'Fonte: Emergência (Reserva)'])
            ->where('goal.recorders', []));
    }

    public function test_sem_conta_definida_soma_apenas_a_moeda_da_meta(): void
    {
        FinancialAccount::factory()->for($this->user)->create(['currency' => Currency::USD, 'initial_balance' => '500.0000']);
        FinancialAccount::factory()->for($this->user)->create(['currency' => Currency::USD, 'initial_balance' => '250.0000']);
        $dollars = FinancialGoal::factory()->for($this->user)->create(['account_id' => null, 'currency' => Currency::USD, 'target_amount' => '1000.0000']);
        $goal = $this->linked($dollars);

        $this->assertSame('750.0000', $this->measured($goal)->value);
        $this->assertSame('USD', $goal->primaryKpi()->currency);
        $this->assertSame("USD\u{00A0}750,00 de USD\u{00A0}1.000,00", KpiView::make($goal->primaryKpi(), $this->measured($goal))->headline);
    }

    public function test_acompanha_a_troca_de_moeda_e_de_alvo_na_origem(): void
    {
        $goal = $this->linked();
        FinancialAccount::factory()->for($this->user)->create(['currency' => Currency::USD, 'initial_balance' => '500.0000']);
        $this->source->update(['account_id' => null, 'currency' => Currency::USD, 'target_amount' => '1000.0000']);

        $this->assertSame("USD\u{00A0}500,00 de USD\u{00A0}1.000,00", KpiView::make($goal->primaryKpi(), $this->measured($goal))->headline);
    }

    public function test_recusa_meta_financeira_de_outra_pessoa(): void
    {
        $foreign = FinancialGoal::factory()->for($this->planner())->create();

        $this->assertThrows(fn () => $this->linked($foreign), ValidationException::class);
        $this->assertSame(0, Goal::query()->count());
        $this->get(route('planning.goals.create'))->assertInertia(fn (Assert $page) => $page->has('financialGoals', 1)->where('financialGoals.0.id', $this->source->id));
    }

    public function test_bloqueia_registro_manual_e_mudanca_de_alvo(): void
    {
        $goal = $this->linked();

        $this->post(route('planning.measurements.store', $goal->primaryKpi()->id), ['value' => '100', 'kind' => 'in', 'date' => '2027-01-13', 'client_key' => (string) Str::uuid()])->assertSessionHasErrors('value');
        $this->assertThrows(fn () => app(GoalService::class)->changeTarget($goal->primaryKpi(), ['target' => '1.0000'], $this->day('2027-01-18')), ValidationException::class);
        $this->assertSame('12000.0000', $this->source->refresh()->target_amount);
    }

    public function test_semana_passada_nao_recebe_o_saldo_de_hoje(): void
    {
        $goal = $this->linked();
        $this->deposit('1000.0000', '2027-01-12');

        $this->assertSame('3000.0000', $this->measured($goal, '2027-01-04')->value);
        $this->assertSame('4000.0000', $this->measured($goal)->value);
    }

    public function test_revisao_fechada_guarda_valor_alvo_escopo_e_data(): void
    {
        $goal = $this->linked();
        $this->onDay('2027-01-17', '20:00');
        $reviews = app(ReviewService::class);
        $review = $reviews->close($this->user, new Week($this->day('2027-01-11'), $this->user->today()), [], []);
        $this->onDay('2027-01-20');
        $this->deposit('5000.0000', '2027-01-19');
        $this->source->update(['target_amount' => '99999.0000']);

        $saved = $review->refresh()->snapshot[0]['kpis'][0]['result'];
        $this->assertSame(['3000.0000', '12000.0000', 'Reserva', '2027-01-17'], [$saved['value'], $saved['target'], $saved['source']['scope'], $saved['source']['date']]);
        $this->assertSame([], $reviews->corrections($review, $this->user));

        $this->source->delete();
        $this->assertSame([], $reviews->corrections($review->refresh(), $this->user));
        $this->assertSame(1, Goal::query()->whereKey($goal->id)->count());
        $this->get(route('planning.review', '2027-01-11'))->assertInertia(fn (Assert $page) => $page->where('tracks.0.goals.0.kpis.0.view.headline', "R$\u{00A0}3.000,00 de R$\u{00A0}12.000,00"));
    }

    public function test_fonte_perdida_aparece_como_indisponivel_e_nao_como_zero(): void
    {
        $archived = $this->linked();
        $this->account->delete();
        $this->assertNull($this->measured($archived)->value);

        $this->source->delete();
        $this->get(route('planning.goals.show', $archived->id))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('goal.primary.headline', 'Fonte indisponível')->where('goal.primary.percent', null));
    }

    private function linked(?FinancialGoal $source = null): Goal
    {
        $this->actingAs($this->user);

        return $this->goal($this->track, 'Acumulação', ['financial_goal_id' => ($source ?? $this->source)->id]);
    }

    private function deposit(string $amount, string $date): void
    {
        Transaction::factory()->for($this->user)->create([
            'account_id' => $this->account->id, 'type' => TransactionType::Income, 'amount' => $amount, 'transaction_date' => $date,
        ]);
    }
}
