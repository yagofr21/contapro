<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSchedule;
use App\Modules\Finance\Queries\FinancialForecastQuery;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class FinancialForecastTest extends TestCase
{
    use RefreshDatabase;

    public function test_six_month_balance_reconciles_with_opening_cash(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-31 12:00'));
        $user = User::factory()->create(['timezone' => 'America/Sao_Paulo']);
        $account = FinancialAccount::factory()->for($user)->create([
            'type' => 'checking', 'currency' => 'BRL', 'initial_balance' => '5437.78', 'created_at' => '2026-07-01',
        ]);
        foreach (['2026-07-10', '2026-08-10', '2026-09-10'] as $date) {
            foreach (['income' => '2049.11', 'expense' => '2776.64'] as $type => $amount) {
                Transaction::factory()->for($user)->for($account, 'account')->create([
                    'type' => $type, 'amount' => $amount, 'transaction_date' => $date,
                ]);
            }
        }
        $forecast = app(FinancialForecastQuery::class)->forUser($user, 'BRL', 3);
        $this->assertSame('3255.1900', $forecast['opening_balance']);
        $this->assertSame('-1109.9900', $forecast['months'][6]['balance']);
        $this->assertCount(25, $forecast['months']);
    }

    public function test_installment_ends_and_unpaid_card_purchase_hits_cash_once(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-15 12:00'));
        $user = User::factory()->create(['timezone' => 'America/Sao_Paulo']);
        $cash = FinancialAccount::factory()->for($user)->create(['type' => 'checking', 'currency' => 'BRL', 'initial_balance' => '1000']);
        $card = FinancialAccount::factory()->for($user)->create([
            'type' => 'credit_card', 'currency' => 'BRL', 'initial_balance' => '0', 'credit_closing_day' => 20, 'credit_due_day' => 28,
        ]);
        Installment::factory()->for($user)->for($cash, 'account')->create([
            'type' => 'expense', 'amount' => '60', 'total_amount' => '180', 'total_count' => 3, 'remaining_count' => 3, 'next_due_date' => '2026-11-10',
        ]);
        Transaction::factory()->for($user)->for($card, 'account')->create([
            'type' => 'expense', 'amount' => '250', 'transaction_date' => '2026-10-13',
        ]);
        $payment = (string) Str::uuid();
        Transaction::factory()->for($user)->for($cash, 'account')->create([
            'type' => 'transfer_out', 'amount' => '100', 'transaction_date' => '2026-10-25', 'transfer_id' => $payment,
        ]);
        Transaction::factory()->for($user)->for($card, 'account')->create([
            'type' => 'transfer_in', 'amount' => '100', 'transaction_date' => '2026-10-25', 'transfer_id' => $payment, 'invoice_cycle' => '2026-10-20',
        ]);
        $forecast = app(FinancialForecastQuery::class)->forUser($user, 'BRL', 3);
        $this->assertSame('750.0000', $forecast['months'][0]['balance']);
        $this->assertSame('60.0000', $forecast['months'][3]['installments']);
        $this->assertSame('0.0000', $forecast['months'][4]['installments']);
        $this->assertSame('2027-01', $forecast['reliefs'][0]['month']);
        $this->assertSame('180.0000', $forecast['reliefs'][0]['outstanding']);
    }

    public function test_history_counts_empty_months_and_keeps_extraordinary_income_out_of_the_projection(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-15 12:00'));
        $user = User::factory()->create(['timezone' => 'America/Sao_Paulo']);
        $cash = FinancialAccount::factory()->for($user)->create([
            'type' => 'checking', 'currency' => 'BRL', 'initial_balance' => '-2000', 'created_at' => '2026-06-15',
        ]);
        foreach ([
            ['income', '300', null],
            ['income', '500', 'extraordinary'],
            ['income', '900', 'refund'],
            ['transfer_in', '1000', null],
            ['expense', '120', null],
        ] as [$type, $amount, $nature]) {
            Transaction::factory()->for($user)->for($cash, 'account')->create([
                'type' => $type, 'amount' => $amount, 'transaction_date' => '2026-07-10', 'forecast_nature' => $nature,
            ]);
        }
        $forecast = app(FinancialForecastQuery::class)->forUser($user, 'BRL', 6);
        $this->assertSame(3, $forecast['history_count']);
        $this->assertSame('0.0000', $forecast['history']['2026-08']['expenses']);
        $this->assertSame('500.0000', $forecast['extraordinary_income']);
        $this->assertSame('100.0000', $forecast['months'][1]['income']);
        $this->assertSame('40.0000', $forecast['months'][1]['expenses']);
        $this->assertSame('60.0000', $forecast['months'][1]['net']);
    }

    public function test_known_expenses_replace_historical_estimates_and_recurring_expenses_end_on_schedule(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-31 12:00'));
        $user = User::factory()->create(['timezone' => 'America/Sao_Paulo']);
        $cash = FinancialAccount::factory()->for($user)->create([
            'type' => 'checking', 'currency' => 'BRL', 'initial_balance' => '1000', 'created_at' => '2026-07-01',
        ]);
        foreach (['2026-07-10', '2026-08-10', '2026-09-10'] as $date) {
            foreach ([[null, '100'], ['recurring', '60']] as [$nature, $amount]) {
                Transaction::factory()->for($user)->for($cash, 'account')->create([
                    'type' => 'expense', 'category_id' => null, 'amount' => $amount, 'transaction_date' => $date, 'forecast_nature' => $nature,
                ]);
            }
        }
        TransactionSchedule::factory()->for($user)->for($cash, 'account')->create([
            'type' => 'expense', 'amount' => '60', 'frequency' => 'monthly', 'starts_on' => '2026-11-12',
            'next_run_date' => '2026-11-12', 'ends_on' => '2026-12-12', 'is_active' => true,
        ]);
        Transaction::factory()->for($user)->for($cash, 'account')->create([
            'type' => 'expense', 'category_id' => null, 'amount' => '40', 'transaction_date' => '2026-11-15',
        ]);
        $removed = Transaction::factory()->for($user)->for($cash, 'account')->create([
            'type' => 'expense', 'amount' => '5000', 'transaction_date' => '2026-11-15',
        ]);
        $removed->delete();

        $forecast = app(FinancialForecastQuery::class)->forUser($user, 'BRL', 3);
        $this->assertSame('60.0000', $forecast['months'][1]['variable']);
        $this->assertSame('60.0000', $forecast['months'][1]['recurring']);
        $this->assertSame('40.0000', $forecast['months'][1]['scheduled']);
        $this->assertSame('160.0000', $forecast['months'][1]['expenses']);
        $this->assertSame('160.0000', $forecast['months'][2]['expenses']);
        $this->assertSame('100.0000', $forecast['months'][3]['expenses']);
    }

    public function test_card_installment_remains_unpaid_until_its_invoice_is_settled(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-15 12:00'));
        $user = User::factory()->create(['timezone' => 'America/Sao_Paulo']);
        $card = FinancialAccount::factory()->for($user)->create([
            'type' => 'credit_card', 'currency' => 'BRL', 'initial_balance' => '0', 'credit_closing_day' => 12, 'credit_due_day' => 20,
        ]);
        $series = Installment::factory()->for($user)->for($card, 'account')->create([
            'type' => 'expense', 'amount' => '60', 'total_amount' => '120', 'total_count' => 2, 'remaining_count' => 0, 'next_due_date' => '2026-11-13',
        ]);
        foreach (['2026-09-13', '2026-10-13'] as $date) {
            Transaction::factory()->for($user)->for($card, 'account')->create([
                'type' => 'expense', 'amount' => '60', 'transaction_date' => $date, 'installment_id' => $series->id,
            ]);
        }
        Transaction::factory()->for($user)->for($card, 'account')->create([
            'type' => 'transfer_in', 'amount' => '60', 'transaction_date' => '2026-10-14', 'invoice_cycle' => '2026-10-12',
        ]);

        $forecast = app(FinancialForecastQuery::class)->forUser($user, 'BRL', 3);
        $this->assertSame(1, $forecast['reliefs'][0]['paid']);
        $this->assertSame(1, $forecast['reliefs'][0]['remaining']);
        $this->assertSame('60.0000', $forecast['reliefs'][0]['outstanding']);
        $this->assertSame('2026-11-20', $forecast['reliefs'][0]['ends_on']);
        $this->assertSame('60.0000', $forecast['months'][1]['invoice']);
    }

    public function test_trends_route_uses_authenticated_user_currency_and_history(): void
    {
        $user = User::factory()->create();
        $this->get(route('trends.index'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('trends.index', ['currency' => 'EUR', 'forecast_history' => 12]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Trends/Index')
                ->where('forecast.currency', 'EUR')->where('forecast.history_window', 12)
                ->where('forecast.opening_balance', '0.0000')->has('forecast.months', 25));
    }
}
