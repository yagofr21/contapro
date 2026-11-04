<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Finance\Enums\ScheduleFrequency;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\ExpectedIncome;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AgendaProjectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_agenda_lists_schedule_and_installment_events(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create();
        TransactionSchedule::factory()->for($user)->create([
            'account_id' => $account->id,
            'type' => TransactionType::Expense,
            'amount' => '150.0000',
            'frequency' => ScheduleFrequency::Monthly,
            'starts_on' => '2026-09-01',
            'next_run_date' => '2026-09-10',
            'description' => 'Aluguel',
        ]);
        Installment::factory()->for($user)->create([
            'account_id' => $account->id,
            'type' => TransactionType::Expense,
            'amount' => '199.9000',
            'total_count' => 3,
            'remaining_count' => 3,
            'next_due_date' => '2026-09-05',
            'description' => 'Celular',
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-09-01'));

        $this->actingAs($user)
            ->get(route('agenda.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Agenda/Index')
                ->has('events', 4)
                ->where('events.0.date', '2026-09-05')
                ->where('events.0.kind', 'installment')
                ->where('events.1.date', '2026-09-10')
                ->where('events.1.kind', 'schedule')
                ->where('events.2.date', '2026-10-05')
                ->where('events.3.date', '2026-10-10'));
    }

    public function test_projection_computes_projected_balance(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create([
            'initial_balance' => '1000.0000',
        ]);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Income,
            'amount' => '500.0000',
            'transaction_date' => '2026-08-31',
        ]);
        TransactionSchedule::factory()->for($user)->create([
            'account_id' => $account->id,
            'type' => TransactionType::Expense,
            'amount' => '200.0000',
            'frequency' => ScheduleFrequency::Monthly,
            'starts_on' => '2026-09-01',
            'next_run_date' => '2026-09-10',
            'description' => 'Conta',
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-09-01'));

        $this->actingAs($user)
            ->get(route('agenda.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Agenda/Index')
                ->has('projection', 1)
                ->where('projection.0.balance', '1500.0000')
                ->where('projection.0.projected_balance', '1100.0000'));
    }

    public function test_agenda_includes_pending_expected_incomes_in_projection(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create([
            'currency' => 'BRL',
            'initial_balance' => '1000.0000',
        ]);

        ExpectedIncome::factory()->for($user)->create([
            'account_id' => $account->id,
            'currency' => 'BRL',
            'description' => 'Salário',
            'amount' => '700.0000',
            'expected_date' => '2026-09-03',
            'received_at' => null,
        ]);
        ExpectedIncome::factory()->for($user)->create([
            'account_id' => $account->id,
            'currency' => 'BRL',
            'description' => 'Recebida',
            'amount' => '900.0000',
            'expected_date' => '2026-09-04',
            'received_at' => '2026-09-02',
        ]);
        ExpectedIncome::factory()->for($user)->create([
            'account_id' => $account->id,
            'currency' => 'BRL',
            'description' => 'Fora do horizonte',
            'amount' => '100.0000',
            'expected_date' => '2026-12-01',
            'received_at' => null,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-09-01'));

        $this->actingAs($user)
            ->get(route('agenda.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Agenda/Index')
                ->has('events', 1)
                ->where('events.0.date', '2026-09-03')
                ->where('events.0.kind', 'expected_income')
                ->where('events.0.type', 'income')
                ->where('events.0.description', 'Salário')
                ->where('projection.0.balance', '1000.0000')
                ->where('projection.0.projected_balance', '1700.0000'));
    }

    public function test_future_transactions_are_projected_once_and_do_not_change_today_balance(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-01'));
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['initial_balance' => '1000.0000']);
        Transaction::factory()->for($user)->for($account, 'account')->create([
            'type' => TransactionType::Expense,
            'amount' => '200.0000',
            'transaction_date' => '2026-09-10',
        ]);
        $this->actingAs($user)->get(route('agenda.index'))->assertInertia(fn (Assert $page) => $page
            ->where('projection.0.balance', '1000.0000')
            ->where('projection.0.projected_balance', '800.0000')
            ->where('events.0.kind', 'transaction'));
    }

    public function test_installment_projection_keeps_month_end_dates_without_overflow(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01'));
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['initial_balance' => '1000.0000']);
        Installment::factory()->for($user)->create([
            'account_id' => $account->id,
            'type' => TransactionType::Expense,
            'amount' => '100.0000',
            'total_amount' => '300.0000',
            'total_count' => 3,
            'remaining_count' => 3,
            'next_due_date' => '2026-01-31',
        ]);

        $this->actingAs($user)->get(route('agenda.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events', 2)
                ->where('events.0.date', '2026-01-31')
                ->where('events.1.date', '2026-02-28')
                ->where('projection.0.projected_balance', '800.0000'));
    }

    public function test_installment_projection_includes_the_final_rounding_remainder(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-01'));
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create(['initial_balance' => '100.0000']);
        Installment::factory()->for($user)->create([
            'account_id' => $account->id,
            'type' => TransactionType::Expense,
            'amount' => '33.3300',
            'total_amount' => '100.0000',
            'total_count' => 3,
            'remaining_count' => 1,
            'next_due_date' => '2026-09-05',
        ]);

        $this->actingAs($user)->get(route('agenda.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('events.0.amount', '33.3400')
                ->where('projection.0.projected_balance', '66.6600'));
    }

    public function test_recurring_transfer_projects_both_accounts_without_changing_the_total(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-01'));
        $user = User::factory()->create();
        $source = FinancialAccount::factory()->for($user)->create([
            'name' => 'A Origem', 'currency' => 'BRL', 'initial_balance' => '1000.0000',
        ]);
        $destination = FinancialAccount::factory()->for($user)->create([
            'name' => 'B Destino', 'currency' => 'BRL', 'initial_balance' => '200.0000',
        ]);
        TransactionSchedule::factory()->for($user)->create([
            'account_id' => $source->id,
            'destination_account_id' => $destination->id,
            'category_id' => null,
            'type' => TransactionType::TransferOut,
            'amount' => '100.0000',
            'frequency' => ScheduleFrequency::Monthly,
            'starts_on' => '2026-09-05',
            'next_run_date' => '2026-09-05',
            'ends_on' => '2026-09-05',
        ]);

        $this->actingAs($user)->get(route('agenda.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('events', 2)
                ->where('events.0.type', 'transfer_out')
                ->where('events.0.account_id', $source->id)
                ->where('events.1.type', 'transfer_in')
                ->where('events.1.account_id', $destination->id)
                ->where('events.1.account_name', 'B Destino')
                ->where('events.1.currency', 'BRL')
                ->where('events.0.date', '2026-09-05')
                ->where('events.1.date', '2026-09-05')
                ->where('projection.0.projected_balance', '900.0000')
                ->where('projection.1.projected_balance', '300.0000'));
    }

    public function test_agenda_preserves_currency_for_events_from_soft_deleted_accounts(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-26'));
        $user = User::factory()->create();
        $source = FinancialAccount::factory()->for($user)->create(['currency' => 'USD']);
        $destination = FinancialAccount::factory()->for($user)->create(['currency' => 'USD']);
        ExpectedIncome::factory()->for($user)->create([
            'account_id' => $source->id, 'currency' => 'USD', 'amount' => '25',
            'expected_date' => '2026-10-27', 'received_at' => null,
        ]);
        TransactionSchedule::factory()->for($user)->create([
            'account_id' => $source->id, 'destination_account_id' => $destination->id,
            'type' => TransactionType::TransferOut, 'amount' => '10',
            'frequency' => ScheduleFrequency::Monthly, 'next_run_date' => '2026-10-28',
            'starts_on' => '2026-10-28', 'ends_on' => '2026-10-28', 'is_active' => true,
        ]);
        Installment::factory()->for($user)->create([
            'account_id' => $source->id, 'amount' => '30', 'total_count' => 1,
            'remaining_count' => 1, 'next_due_date' => '2026-10-29',
        ]);
        $source->delete();
        $destination->delete();

        $this->actingAs($user)->get(route('agenda.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events', 4)
                ->where('events.0.currency', 'USD')
                ->where('events.0.account_name', $source->name)
                ->where('events.1.currency', 'USD')
                ->where('events.1.account_name', $source->name)
                ->where('events.2.currency', 'USD')
                ->where('events.2.account_name', $destination->name)
                ->where('events.3.currency', 'USD')
                ->where('events.3.account_name', $source->name)
                ->has('projection', 0));
    }

    public function test_agenda_exposes_the_projection_window_in_the_users_timezone(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-27 01:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'America/Sao_Paulo']);
        $this->actingAs($user)->get(route('agenda.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('asOf', '2026-10-26')
                ->where('horizonEnd', '2026-12-25')
                ->has('events', 0)
                ->has('projection', 0));
    }
}
