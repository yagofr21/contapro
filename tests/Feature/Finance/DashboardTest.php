<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\ExpectedIncome;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSchedule;
use App\Modules\Investment\Enums\AssetTransactionType;
use App\Modules\Investment\Models\Asset;
use App\Modules\Investment\Models\AssetTransaction;
use App\Modules\Investment\Models\Portfolio;
use App\Modules\Investment\Models\PortfolioHolding;
use App\Modules\MarketData\Models\PriceHistory;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_calculates_current_users_summary(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create([
            'initial_balance' => '1000.0000',
        ]);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Income,
            'amount' => '500.0000',
            'transaction_date' => now(),
        ]);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Expense,
            'amount' => '125.0000',
            'transaction_date' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('financialSummaries.0.currency', 'BRL')
                ->where('financialSummaries.0.balance', '1375.0000')
                ->where('financialSummaries.0.income', '500.0000')
                ->where('financialSummaries.0.expenses', '125.0000')
                ->where('financialSummaries.0.net', '375.0000')
                ->has('recentTransactions', 2));
    }

    public function test_dashboard_separates_available_balance_card_debt_and_financial_position(): void
    {
        Carbon::setTestNow('2026-09-10 10:00:00');

        try {
            $user = User::factory()->create();
            $checking = FinancialAccount::factory()->for($user)->create([
                'type' => FinancialAccountType::Checking,
                'currency' => 'BRL',
                'initial_balance' => '1000.0000',
            ]);
            $investmentAccount = FinancialAccount::factory()->for($user)->create([
                'type' => FinancialAccountType::Investment,
                'currency' => 'BRL',
                'initial_balance' => '300.0000',
            ]);
            $card = FinancialAccount::factory()->for($user)->creditCard()->create([
                'currency' => 'BRL',
                'initial_balance' => '-100.0000',
            ]);
            Transaction::factory()->for($user)->for($checking, 'account')->create([
                'type' => TransactionType::Income,
                'amount' => '200.0000',
                'transaction_date' => '2026-09-09',
            ]);
            Transaction::factory()->for($user)->for($card, 'account')->create([
                'type' => TransactionType::Expense,
                'amount' => '250.0000',
                'transaction_date' => '2026-09-10',
            ]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('financialSummaries.0.available_balance', '1200.0000')
                    ->where('financialSummaries.0.reserves', '300.0000')
                    ->where('financialSummaries.0.current_invoices', '250.0000')
                    ->where('financialSummaries.0.credit_card_debt', '350.0000')
                    ->where('financialSummaries.0.financial_position', '1150.0000')
                    ->where('creditCards.0.current_invoice', '250.0000')
                    ->where('creditCards.0.overdue_balance', '100.0000'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_limits_upcoming_events_per_currency(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $tomorrow = CarbonImmutable::now()->addDay();

        foreach (['BRL' => 8, 'USD' => 1] as $currency => $count) {
            $account = FinancialAccount::factory()->for($user)->create(['currency' => $currency]);
            ExpectedIncome::factory()->for($user)->count($count)->create([
                'account_id' => $account->id,
                'currency' => $currency,
                'expected_date' => $currency === 'BRL' ? $tomorrow : $tomorrow->addDay(),
                'received_at' => null,
            ]);
        }

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('nextEvents', 6)
                ->where('nextEvents.4.currency', 'BRL')
                ->where('nextEvents.5.currency', 'USD'));
    }

    public function test_dashboard_includes_pending_expected_income_in_planned_income(): void
    {
        Carbon::setTestNow('2026-09-16 10:00:00');

        try {
            $user = User::factory()->create();
            $account = FinancialAccount::factory()->for($user)->create(['currency' => 'BRL']);
            ExpectedIncome::factory()->for($user)->create([
                'account_id' => $account->id,
                'currency' => 'BRL',
                'amount' => '250.0000',
                'expected_date' => '2026-09-20',
                'received_at' => null,
            ]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('financialSummaries.0.planned_income', '250.0000')
                    ->where('financialSummaries.0.planned_net', '250.0000')
                    ->where('nextEvents.0.kind', 'expected_income'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_separates_realized_and_planned_month_values(): void
    {
        Carbon::setTestNow('2026-09-16 10:00:00');

        try {
            $user = User::factory()->create();
            $account = FinancialAccount::factory()->for($user)->create(['currency' => 'BRL']);

            Transaction::factory()->for($user)->for($account, 'account')->create([
                'type' => TransactionType::Income,
                'amount' => '500.0000',
                'transaction_date' => '2026-09-10',
            ]);
            Transaction::factory()->for($user)->for($account, 'account')->create([
                'type' => TransactionType::Expense,
                'amount' => '125.0000',
                'transaction_date' => '2026-09-11',
            ]);
            Transaction::factory()->for($user)->for($account, 'account')->create([
                'type' => TransactionType::Income,
                'amount' => '900.0000',
                'transaction_date' => '2026-09-20',
            ]);
            Transaction::factory()->for($user)->for($account, 'account')->create([
                'type' => TransactionType::Expense,
                'amount' => '300.0000',
                'transaction_date' => '2026-09-21',
            ]);
            Transaction::factory()->for($user)->for($account, 'account')->create([
                'type' => TransactionType::TransferOut,
                'amount' => '777.0000',
                'transaction_date' => '2026-09-12',
            ]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('financialSummaries.0.currency', 'BRL')
                    ->where('financialSummaries.0.income', '500.0000')
                    ->where('financialSummaries.0.expenses', '125.0000')
                    ->where('financialSummaries.0.net', '375.0000')
                    ->where('financialSummaries.0.planned_income', '900.0000')
                    ->where('financialSummaries.0.planned_expenses', '300.0000')
                    ->where('financialSummaries.0.planned_net', '600.0000')
                    ->where('monthlyTrends.0.months.5.month', '2026-09')
                    ->where('monthlyTrends.0.months.5.income', '500.0000')
                    ->where('monthlyTrends.0.months.5.expenses', '125.0000')
                    ->has('categoryExpenses', 1)
                    ->where('categoryExpenses.0.total', '125.0000'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dashboard_separates_currencies_and_excludes_portfolio_positions(): void
    {
        $user = User::factory()->create();
        $brl = FinancialAccount::factory()->for($user)->create(['currency' => 'BRL', 'initial_balance' => '100.0000']);
        $usd = FinancialAccount::factory()->for($user)->create(['currency' => 'USD', 'initial_balance' => '50.0000']);
        Transaction::factory()->for($user)->for($brl, 'account')->create([
            'type' => TransactionType::Income,
            'amount' => '20.0000',
            'transaction_date' => now(),
        ]);
        Transaction::factory()->for($user)->for($usd, 'account')->create([
            'type' => TransactionType::Income,
            'amount' => '10.0000',
            'transaction_date' => now(),
        ]);
        Transaction::factory()->for($user)->for($brl, 'account')->create([
            'type' => TransactionType::Income,
            'amount' => '999.0000',
            'transaction_date' => now()->addMonth(),
        ]);
        $portfolio = Portfolio::factory()->for($user)->create(['currency' => 'BRL']);
        $asset = Asset::factory()->create(['currency' => 'BRL']);
        PortfolioHolding::factory()->for($portfolio)->for($asset)->create(['quantity' => '2', 'average_cost' => '100']);
        PriceHistory::factory()->for($asset)->create(['close' => '110', 'adjusted_close' => '120', 'price_date' => now()]);
        AssetTransaction::factory()->for($portfolio)->for($asset)->create([
            'type' => AssetTransactionType::Dividend,
            'quantity' => '0',
            'unit_price' => '0',
            'fees' => '0',
            'gross_amount' => '12',
            'net_amount' => '10',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('financialSummaries.0.balance', '120.0000')
                ->where('financialSummaries.0.income', '20.0000')
                ->where('financialSummaries.2.currency', 'USD')
                ->where('financialSummaries.2.balance', '60.0000')
                ->where('financialSummaries.2.income', '10.0000')
                ->missing('investments')
                ->where('financialSummaries.0.reserves', '0.0000')
                ->where('financialSummaries.0.financial_position', '120.0000'));
    }

    public function test_dashboard_provides_monthly_income_vs_expense_trend(): void
    {
        $this->travelTo(Carbon::parse('2026-09-15 12:00:00'));

        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['currency' => 'BRL']);
        $thisMonth = now()->format('Y-m');
        $lastMonth = now()->subMonth()->format('Y-m');
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Income,
            'amount' => '700.0000',
            'transaction_date' => now()->startOfMonth()->addDays(2),
        ]);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Expense,
            'amount' => '300.0000',
            'transaction_date' => now()->startOfMonth()->addDays(3),
        ]);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Income,
            'amount' => '900.0000',
            'transaction_date' => now()->subMonth()->startOfMonth(),
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('monthlyTrends', 3)
                ->where('monthlyTrends.0.currency', 'BRL')
                ->where('monthlyTrends.0.months.4.month', $lastMonth)
                ->where('monthlyTrends.0.months.4.income', '900.0000')
                ->where('monthlyTrends.0.months.5.month', $thisMonth)
                ->where('monthlyTrends.0.months.5.income', '700.0000')
                ->where('monthlyTrends.0.months.5.expenses', '300.0000'));
    }

    public function test_dashboard_reports_items_needing_attention(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['currency' => 'BRL']);
        $budget = Budget::factory()->for($user)->create([
            'limit_amount' => '100.0000',
            'starts_on' => now()->startOfMonth(),
        ]);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Expense,
            'amount' => '150.0000',
            'category_id' => $budget->category_id,
            'transaction_date' => now(),
        ]);
        ExpectedIncome::factory()->for($user)->create([
            'currency' => 'BRL',
            'received_at' => null,
        ]);
        TransactionSchedule::factory()->for($user)->for($account, 'account')->create([
            'is_active' => true,
            'next_run_date' => today(),
        ]);
        $portfolio = Portfolio::factory()->for($user)->create(['currency' => 'BRL']);
        $asset = Asset::factory()->create(['currency' => 'BRL']);
        PortfolioHolding::factory()->for($portfolio)->for($asset)->create(['quantity' => '2', 'average_cost' => '100']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('attention.pending_expected_incomes', 1)
                ->where('attention.due_events', 1)
                ->where('attention.budgets_over_limit', 1)
                ->missing('attention.unpriced_holdings'));
    }

    public function test_open_invoices_include_unpaid_closed_and_overdue_cycles_but_not_future_cycles(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-18'));
        $user = User::factory()->create();
        $card = FinancialAccount::factory()->for($user)->creditCard()->create([
            'currency' => 'BRL', 'initial_balance' => '0', 'credit_closing_day' => 15, 'credit_due_day' => 22,
        ]);
        foreach (['2026-08-10' => '100', '2026-09-10' => '200', '2026-09-20' => '300', '2026-10-20' => '400'] as $date => $amount) {
            Transaction::factory()->for($user)->for($card, 'account')->create([
                'type' => TransactionType::Expense, 'amount' => $amount, 'transaction_date' => $date,
            ]);
        }
        Transaction::factory()->for($user)->for($card, 'account')->create([
            'type' => TransactionType::TransferIn, 'amount' => '100', 'transaction_date' => '2026-09-18', 'invoice_cycle' => '2026-09-15',
        ]);
        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('financialSummaries.0.open_invoices', '500.0000')
            ->where('financialSummaries.0.current_invoices', '300.0000')
            ->where('financialSummaries.0.credit_card_debt', '900.0000'));
    }

    public function test_dashboard_explains_balance_composition_and_the_reference_period(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-27 01:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'America/Sao_Paulo']);
        $account = FinancialAccount::factory()->for($user)->create([
            'currency' => 'BRL', 'type' => FinancialAccountType::Checking,
            'initial_balance' => '1000',
        ]);
        foreach ([['income', '200'], ['transfer_in', '50'], ['expense', '100'], ['transfer_out', '25']] as [$type, $amount]) {
            Transaction::factory()->for($user)->for($account, 'account')->create([
                'type' => $type, 'amount' => $amount, 'transaction_date' => '2026-10-26',
            ]);
        }
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => 'expense', 'amount' => '900', 'transaction_date' => '2026-10-27',
        ]);
        FinancialAccount::factory()->create(['currency' => 'BRL', 'initial_balance' => '9999']);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('reference.date', '2026-10-26')
                ->where('reference.timezone', 'America/Sao_Paulo')
                ->where('reference.calculated_at', '2026-10-26T22:00:00-03:00')
                ->where('reference.month_start', '2026-10-01')
                ->where('reference.month_end', '2026-10-31')
                ->where('reference.horizon_end', '2026-11-25')
                ->has('accounts', 1)
                ->where('accounts.0.credits', '250.0000')
                ->where('accounts.0.debits', '125.0000')
                ->where('accounts.0.balance', '1125.0000')
                ->where('financialSummaries.0.available_balance', '1125.0000')
                ->where('financialSummaries.0.income', '200.0000')
                ->where('financialSummaries.0.expenses', '100.0000'));
    }

    public function test_dashboard_keeps_the_requested_currency_and_falls_back_to_reais(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['USD' => 'USD', 'invalida' => 'BRL'] as $requested => $expected) {
            $this->get(route('dashboard', ['currency' => $requested]))
                ->assertInertia(fn ($page) => $page->where('currency', $expected));
        }
    }
}
