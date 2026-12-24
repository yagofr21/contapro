<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Finance\Actions\AccrueSavingsYields;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\SavingsPot;
use App\Modules\Finance\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SavingsPotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->travelTo('2026-12-24 12:00:00');
    }

    public function test_published_rates_become_compounded_yields_only_once(): void
    {
        $pot = $this->pot(['cdi_percentage' => '120', 'accrued_through' => '2026-12-18']);
        $this->fakeRates(['21/12/2026' => '0.050788', '22/12/2026' => '0.050788']);
        $today = CarbonImmutable::parse('2026-12-24');

        $this->assertSame(2, app(AccrueSavingsYields::class)->handle($today));
        $this->assertSame(0, app(AccrueSavingsYields::class)->handle($today));

        $yields = Transaction::query()->orderBy('transaction_date')->get();
        $this->assertSame(['60.9500', '60.9800'], $yields->pluck('amount')->all());
        $this->assertSame(['2026-12-21', '2026-12-22'], $yields->map(fn (Transaction $yield): string => $yield->transaction_date->toDateString())->all());
        $this->assertSame('2026-12-22', $pot->refresh()->accrued_through->toDateString());
    }

    public function test_late_rate_is_recorded_on_a_later_run(): void
    {
        $this->pot(['accrued_through' => '2026-12-22']);
        Http::fakeSequence()->push(['erro' => []], 404)->push([['data' => '23/12/2026', 'valor' => '0.050788']]);

        $this->artisan('savings:accrue')->assertSuccessful();
        $this->assertDatabaseCount('transactions', 0);
        $this->artisan('savings:accrue')->assertSuccessful();
        $this->assertDatabaseHas('transactions', ['type' => 'income', 'amount' => '50.79']);
    }

    public function test_income_tax_is_deducted_when_configured(): void
    {
        $this->pot(['tax_rate' => '22.5', 'accrued_through' => '2026-12-22']);
        $this->fakeRates(['23/12/2026' => '0.050788']);

        app(AccrueSavingsYields::class)->handle(CarbonImmutable::parse('2026-12-24'));

        $this->assertSame('39.3600', Transaction::query()->sole()->amount);
    }

    public function test_central_bank_failure_records_nothing(): void
    {
        $pot = $this->pot(['accrued_through' => '2026-12-22']);
        Http::fake(['*' => Http::response('', 503)]);

        $this->artisan('savings:accrue')->assertFailed();

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('2026-12-22', $pot->refresh()->accrued_through->toDateString());
    }

    public function test_manual_and_archived_pots_do_not_accrue(): void
    {
        $this->pot(['is_automatic' => false, 'accrued_through' => '2026-12-22']);
        $this->pot(['accrued_through' => '2026-12-22'])->account->update(['is_archived' => true]);

        $this->assertSame(0, app(AccrueSavingsYields::class)->handle(CarbonImmutable::parse('2026-12-24')));
        Http::assertNothingSent();
    }

    public function test_informed_balances_record_only_the_difference_and_prevent_double_yield(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create(['type' => 'income']);
        $higher = $this->pot(['user_id' => $user->id, 'category_id' => $category->id, 'accrued_through' => '2026-12-21']);
        $lower = $this->pot(['user_id' => $user->id, 'is_automatic' => false]);
        $payload = ['balances' => [
            ['savings_pot_id' => $higher->id, 'balance' => '100050.79'],
            ['savings_pot_id' => $lower->id, 'balance' => '99990.00'],
        ]];

        $this->actingAs($user)->post('/caixinhas/saldos', $payload)->assertSessionHasNoErrors();
        $this->post('/caixinhas/saldos', $payload)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseHas('transactions', ['account_id' => $higher->account_id, 'type' => 'income', 'amount' => '50.79', 'category_id' => $category->id]);
        $this->assertDatabaseHas('transactions', ['account_id' => $lower->account_id, 'type' => 'expense', 'amount' => '10', 'category_id' => null]);
        $this->assertSame(0, app(AccrueSavingsYields::class)->handle(CarbonImmutable::parse('2026-12-24')));
    }

    public function test_pot_is_configured_and_listed_with_its_balance(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['name' => 'Caixinha Nubank', 'initial_balance' => '1000']);

        $this->actingAs($user)->post('/caixinhas', [
            'account_id' => $account->id, 'is_automatic' => true, 'cdi_percentage' => '115,5', 'tax_rate' => '0',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-12-23', SavingsPot::query()->sole()->accrued_through->toDateString());
        $this->get('/caixinhas')->assertInertia(fn (Assert $page) => $page
            ->component('SavingsPots/Index')
            ->where('pots.0.name', 'Caixinha Nubank')
            ->where('pots.0.balance', '1000.0000')
            ->where('pots.0.cdi_percentage', '115.500'));
    }

    public function test_reactivating_automation_does_not_backfill_the_paused_period(): void
    {
        $pot = $this->pot(['is_automatic' => false, 'accrued_through' => '2026-11-01']);

        $this->actingAs($pot->user)->put('/caixinhas/'.$pot->id, [
            'account_id' => $pot->account_id, 'is_automatic' => true, 'cdi_percentage' => '100', 'tax_rate' => '0',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-12-23', $pot->refresh()->accrued_through->toDateString());
    }

    public function test_configuration_rejects_unsuitable_accounts_and_missing_percentage(): void
    {
        $user = User::factory()->create();
        $card = FinancialAccount::factory()->for($user)->creditCard()->create();
        $foreign = FinancialAccount::factory()->create();

        foreach ([$card, $foreign] as $account) {
            $this->actingAs($user)->post('/caixinhas', [
                'account_id' => $account->id, 'is_automatic' => true, 'cdi_percentage' => null, 'tax_rate' => '0',
            ])->assertSessionHasErrors(['account_id', 'cdi_percentage']);
        }
    }

    public function test_pots_are_isolated_between_users(): void
    {
        $pot = $this->pot();
        $this->actingAs(User::factory()->create());

        $this->post('/caixinhas/saldos', ['balances' => [['savings_pot_id' => $pot->id, 'balance' => '1']]])
            ->assertSessionHasErrors('balances.0.savings_pot_id');
        $this->put('/caixinhas/'.$pot->id, [])->assertForbidden();
        $this->delete('/caixinhas/'.$pot->id)->assertForbidden();
        $this->get('/caixinhas')->assertInertia(fn (Assert $page) => $page->has('pots', 0));
        $this->assertDatabaseCount('transactions', 0);
    }

    /** @param array<string, mixed> $attributes */
    private function pot(array $attributes = []): SavingsPot
    {
        $userId = $attributes['user_id'] ?? User::factory()->create()->id;
        $account = FinancialAccount::factory()->create(['user_id' => $userId, 'initial_balance' => '100000']);

        return SavingsPot::factory()->create(['user_id' => $userId, 'account_id' => $account->id, ...$attributes]);
    }

    /** @param array<string, string> $rates */
    private function fakeRates(array $rates): void
    {
        Http::fake(['api.bcb.gov.br/*' => Http::response(
            array_map(fn (string $date, string $rate): array => ['data' => $date, 'valor' => $rate], array_keys($rates), $rates),
        )]);
    }
}
