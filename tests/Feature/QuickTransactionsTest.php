<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\TransactionTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QuickTransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_saves_a_shortcut_and_records_only_its_chosen_amount_and_date(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create();
        $this->actingAs($user)->post('/transaction-templates', [
            'name' => 'Conta remunerada', 'type' => 'income', 'account_id' => $account->id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $template = TransactionTemplate::query()->sole();

        $this->post('/transaction-templates/'.$template->id.'/launch', [
            'amount' => '1.234,56', 'transaction_date' => '2026-12-01',
            'type' => 'expense', 'description' => 'Ignore this',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id, 'account_id' => $account->id, 'type' => 'income',
            'amount' => '1234.5600', 'transaction_date' => '2026-12-01 00:00:00', 'description' => null,
        ]);
    }

    public function test_keeps_shortcuts_private_and_refuses_another_users_accounts(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $account = FinancialAccount::factory()->for($owner)->create();
        $this->actingAs($owner)->post('/transaction-templates', [
            'name' => 'Caixinha', 'type' => 'income', 'account_id' => $account->id,
        ])->assertSessionHasNoErrors();
        $template = TransactionTemplate::query()->sole();

        $this->actingAs($other)->get(route('transactions.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('templates', 0));
        $this->post('/transaction-templates/'.$template->id.'/launch', ['amount' => '10', 'transaction_date' => '2026-12-01'])->assertForbidden();
        $this->delete('/transaction-templates/'.$template->id)->assertForbidden();
        $this->post('/transaction-templates', ['name' => 'Invasão', 'type' => 'income', 'account_id' => $account->id])
            ->assertSessionHasErrors('account_id');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_templates', 1);
    }

    public function test_revalidates_archived_accounts_and_invalid_amounts_before_launching(): void
    {
        $user = User::factory()->create();
        $account = FinancialAccount::factory()->for($user)->create();
        $this->actingAs($user)->post('/transaction-templates', ['name' => 'Caixinha', 'type' => 'income', 'account_id' => $account->id])->assertSessionHasNoErrors();
        $template = TransactionTemplate::query()->sole();
        $this->post('/transaction-templates/'.$template->id.'/launch', ['amount' => '0', 'transaction_date' => 'bad'])
            ->assertSessionHasErrors(['amount', 'transaction_date']);
        $account->update(['is_archived' => true]);
        $this->post('/transaction-templates/'.$template->id.'/launch', ['amount' => '10', 'transaction_date' => '2026-12-01'])
            ->assertSessionHasErrors('account_id');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_records_both_sides_of_a_shortcut_transfer(): void
    {
        $user = User::factory()->create();
        $source = FinancialAccount::factory()->for($user)->create(['currency' => 'BRL']);
        $destination = FinancialAccount::factory()->for($user)->create(['currency' => 'BRL']);
        $this->actingAs($user)->post('/transaction-templates', [
            'name' => 'Caixinha', 'type' => 'transfer', 'account_id' => $source->id, 'destination_account_id' => $destination->id,
        ])->assertSessionHasNoErrors();
        $template = TransactionTemplate::query()->sole();
        $this->post('/transaction-templates/'.$template->id.'/launch', ['amount' => '50,00', 'transaction_date' => '2026-12-01'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('transactions', ['account_id' => $source->id, 'type' => 'transfer_out', 'amount' => '50.0000']);
        $this->assertDatabaseHas('transactions', ['account_id' => $destination->id, 'type' => 'transfer_in', 'amount' => '50.0000']);
    }
}
