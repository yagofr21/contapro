<?php

namespace Tests\Feature\Dashboard;

use App\Enums\Currency;
use App\Models\User;
use App\Modules\Dashboard\Models\WidgetDevice;
use App\Modules\Finance\Enums\BudgetPeriod;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\FinancialGoal;
use App\Modules\Finance\Models\SavingsPot;
use App\Modules\Finance\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class WidgetDevicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 15:00:00');
    }

    public function test_pairs_once_and_reads_the_summary_with_the_issued_token(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('widgets.store'), $this->form())->assertRedirect(route('widgets.index'));
        $code = session('widgetPairing')['code'];
        $this->get(route('widgets.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Profile/Widgets')->where('pairing.code', $code)->has('devices', 0));
        $this->assertDatabaseMissing('widget_devices', ['pairing_code_hash' => $code]);

        $typed = strtolower(substr($code, 0, 4).'-'.substr($code, 4));
        $token = $this->postJson(route('api.widget.pair'), ['code' => $typed])->assertCreated()->json('token');
        $this->postJson(route('api.widget.pair'), ['code' => $code])->assertUnprocessable();

        $this->assertDatabaseMissing('widget_devices', ['token_hash' => $token]);
        $this->summary($token)->assertOk();
        $this->assertNotNull(WidgetDevice::query()->sole()->last_used_at);
        $this->get(route('widgets.index'))->assertInertia(fn (Assert $page) => $page
            ->has('devices', 1)->missing('devices.0.token_hash'));
    }

    public function test_activation_requires_the_current_password_and_an_own_goal(): void
    {
        $goal = FinancialGoal::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('widgets.store'), $this->form(['password' => 'errada', 'financial_goal_id' => $goal->id]))
            ->assertSessionHasErrors(['password', 'financial_goal_id']);

        $this->assertDatabaseCount('widget_devices', 0);
    }

    public function test_refuses_an_expired_code(): void
    {
        WidgetDevice::factory()->awaitingPairing('ABCD2345')->create();
        $this->travel(11)->minutes();

        $this->postJson(route('api.widget.pair'), ['code' => 'ABCD2345'])->assertUnprocessable();
    }

    public function test_limits_pairing_attempts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson(route('api.widget.pair'), ['code' => 'ERRADO22'])->assertUnprocessable();
        }

        $this->postJson(route('api.widget.pair'), ['code' => 'ERRADO22'])->assertTooManyRequests();
    }

    public function test_summary_needs_a_device_token_and_ignores_the_web_session(): void
    {
        $this->actingAs(User::factory()->create())->getJson(route('api.widget.summary'))->assertUnauthorized();
        $this->summary('invalida')->assertUnauthorized();
    }

    public function test_the_token_does_not_open_the_rest_of_the_application(): void
    {
        WidgetDevice::factory()->withToken('chave')->create();

        $this->withToken('chave')->getJson(route('transactions.index'))->assertUnauthorized();
    }

    public function test_disconnecting_revokes_access_and_only_the_owner_can_do_it(): void
    {
        $device = WidgetDevice::factory()->withToken('chave')->create();

        $this->actingAs(User::factory()->create());
        $this->delete(route('widgets.destroy', $device))->assertForbidden();
        $this->patch(route('widgets.update', $device), $this->form())->assertForbidden();
        $this->summary('chave')->assertOk();

        $this->actingAs($device->user)->delete(route('widgets.destroy', $device))->assertRedirect();
        $this->summary('chave')->assertUnauthorized();
    }

    public function test_balances_match_the_dashboard(): void
    {
        $user = User::factory()->create();
        FinancialAccount::factory()->for($user)->create(['initial_balance' => '3000']);
        FinancialAccount::factory()->for($user)->create(['initial_balance' => '9000', 'type' => FinancialAccountType::Investment]);
        FinancialAccount::factory()->for($user)->create(['initial_balance' => '777', 'currency' => Currency::USD]);
        $card = FinancialAccount::factory()->for($user)->creditCard()->create(['initial_balance' => '0']);
        $this->record($user, $card, TransactionType::Expense, '250', '2026-12-21');
        FinancialAccount::factory()->create(['initial_balance' => '5000']);
        WidgetDevice::factory()->for($user)->withToken('chave')->create();

        $summary = $this->summary('chave')->assertOk()->assertJson([
            'available_balance' => '3000.0000', 'daily_budget' => null, 'has_budget' => false,
        ])->json();

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('financialSummaries.0.currency', 'BRL')
            ->where('financialSummaries.0.available_balance', $summary['available_balance'])
            ->where('financialSummaries.0.current_invoices', $summary['current_invoices']));
    }

    public function test_financial_position_only_adds_active_savings_pots_in_reais(): void
    {
        $user = User::factory()->create();
        $pot = function (User $owner, array $account): void {
            SavingsPot::factory()->for($owner)->for(FinancialAccount::factory()->for($owner)->create($account), 'account')->create();
        };
        $pot($user, ['initial_balance' => '1200', 'type' => FinancialAccountType::Savings]);
        $pot($user, ['initial_balance' => '800', 'type' => FinancialAccountType::Investment]);
        $pot($user, ['initial_balance' => '50', 'is_archived' => true]);
        $pot($user, ['initial_balance' => '70', 'currency' => Currency::USD]);
        $pot(User::factory()->create(), ['initial_balance' => '90']);
        FinancialAccount::factory()->for($user)->create(['initial_balance' => '3000']);
        $card = FinancialAccount::factory()->for($user)->creditCard()->create(['initial_balance' => '0']);
        $this->record($user, $card, TransactionType::Expense, '250', '2026-12-21');
        WidgetDevice::factory()->for($user)->withToken('chave')->create();

        $this->summary('chave')->assertJson(['financial_position' => '2000.0000']);
    }

    public function test_calculates_savings_rate_and_daily_budget(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create();
        $food = Category::factory()->for($user)->create();
        $this->budget($user, $food, '1000', BudgetPeriod::Monthly, '2026-12-01');
        // Mais folgado que o mensal: não pode somar limite para a mesma categoria.
        $this->budget($user, $food, '99999', BudgetPeriod::Yearly, '2026-01-01');
        $this->budget($user, Category::factory()->for($user)->create(), '500', BudgetPeriod::Monthly, '2026-11-01');
        $this->record($user, $account, TransactionType::Income, '2000', '2026-12-05');
        $this->record($user, $account, TransactionType::Expense, '400', '2026-12-10', $food);
        $this->record($user, $account, TransactionType::Income, '9000', '2026-12-30');
        WidgetDevice::factory()->for($user)->withToken('chave')->create();

        // Restam 600 para os 10 dias de 22 a 31 de dezembro.
        $this->summary('chave')->assertJson(['savings_rate' => '80.00', 'daily_budget' => '60.0000', 'has_budget' => true]);

        $this->record($user, $account, TransactionType::Expense, '5000', '2026-12-20', $food);
        $this->summary('chave')->assertJson(['savings_rate' => '-170.00', 'daily_budget' => '0.0000']);
    }

    public function test_savings_rate_is_absent_without_income(): void
    {
        WidgetDevice::factory()->withToken('chave')->create();

        $this->summary('chave')->assertJson(['savings_rate' => null, 'goal' => null]);
    }

    public function test_hidden_values_never_leave_the_server(): void
    {
        $user = User::factory()->create();
        FinancialAccount::factory()->for($user)->create(['initial_balance' => '3000']);
        WidgetDevice::factory()->for($user)->withToken('chave')->create(['hide_values' => true]);

        $this->summary('chave')->assertOk()->assertJson([
            'hide_values' => true, 'available_balance' => null, 'current_invoices' => null, 'financial_position' => null, 'daily_budget' => null,
        ]);
    }

    public function test_shows_the_chosen_goal_or_the_next_unfinished_one(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['initial_balance' => '230']);
        $goal = fn (string $name, string $target, string $date): FinancialGoal => FinancialGoal::factory()->for($user)->create([
            'name' => $name, 'target_amount' => $target, 'target_date' => $date, 'account_id' => $account->id,
        ]);
        $goal('Concluída', '100', '2027-01-01');
        $goal('Viagem', '460', '2027-02-01');
        $home = $goal('Apartamento', '1000', '2030-01-01');
        $device = WidgetDevice::factory()->for($user)->withToken('chave')->create();

        $this->summary('chave')->assertJson(['goal' => ['name' => 'Viagem', 'progress' => '50.0000']]);

        $this->actingAs($user)->patch(route('widgets.update', $device), $this->form(['financial_goal_id' => $home->id]))->assertSessionHasNoErrors();
        $this->summary('chave')->assertJson(['goal' => ['name' => 'Apartamento', 'progress' => '23.0000']]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function form(array $changes = []): array
    {
        return [...['name' => 'Meu iPhone', 'hide_values' => false, 'financial_goal_id' => null, 'password' => 'password'], ...$changes];
    }

    /** @return TestResponse<Response> */
    private function summary(string $token): TestResponse
    {
        return $this->withToken($token)->getJson(route('api.widget.summary'));
    }

    private function budget(User $user, Category $category, string $limit, BudgetPeriod $period, string $startsOn): void
    {
        Budget::factory()->for($user)->for($category)->create(['limit_amount' => $limit, 'period' => $period, 'starts_on' => $startsOn]);
    }

    private function record(User $user, FinancialAccount $account, TransactionType $type, string $amount, string $date, ?Category $category = null): void
    {
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => $type, 'amount' => $amount, 'transaction_date' => $date, 'category_id' => $category?->id,
        ]);
    }
}
