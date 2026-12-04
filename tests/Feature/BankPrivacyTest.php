<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Finance\Models\Bank;
use App\Modules\Finance\Models\FinancialAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BankPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_bank_ownership_can_be_recovered_without_exposing_it_to_others(): void
    {
        $user = User::factory()->create();
        $bank = Bank::factory()->create(['user_id' => null, 'is_system' => false]);

        $this->artisan('banks:assign-owner', ['bank' => $bank->id, 'user' => $user->email])->assertSuccessful();

        $this->assertDatabaseHas('banks', ['id' => $bank->id, 'user_id' => $user->id]);
        $this->actingAs($user)->get(route('banks.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('banks', 1));
        $this->actingAs(User::factory()->create())->get(route('banks.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('banks', 0));
    }

    public function test_legacy_migration_preserves_banks_for_each_linked_account_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        FinancialAccount::factory()->for($user)->create(['bank' => 'legacy_bank']);
        FinancialAccount::factory()->for($other)->create(['bank' => 'legacy_bank']);
        $migration = require database_path('migrations/2026_12_04_105249_add_ownership_to_banks_table.php');
        $migration->down();
        DB::table('banks')->insert(['code' => 'legacy_bank', 'label' => 'Banco antigo']);

        $migration->up();

        $this->assertDatabaseHas('banks', ['code' => 'legacy_bank', 'user_id' => $user->id]);
        $this->assertDatabaseHas('banks', ['code' => 'legacy_bank', 'user_id' => $other->id]);
        $this->assertDatabaseCount('banks', 2);
    }

    public function test_keeps_bank_registrations_and_account_usage_private(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $payload = ['code' => 'private_bank', 'label' => 'Banco privado', 'initials' => 'BP', 'color' => '#123456'];
        $this->actingAs($owner)->post(route('banks.store'), $payload)->assertSessionHasNoErrors();
        $bank = Bank::query()->where('code', 'private_bank')->sole();
        FinancialAccount::factory()->for($owner)->create(['bank' => $bank->code]);

        $this->actingAs($other)->get(route('banks.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('banks', 0));
        $this->get(route('accounts.create'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('banks', 0));
        $this->get(route('banks.edit', $bank))->assertForbidden();
        $this->put(route('banks.update', $bank), $payload)->assertForbidden();
        $this->delete(route('banks.destroy', $bank))->assertForbidden();
        $this->assertDatabaseHas('banks', ['id' => $bank->id, 'label' => 'Banco privado']);
    }

    public function test_counts_only_the_current_users_accounts_for_catalog_banks(): void
    {
        $user = User::factory()->create();
        Bank::factory()->create(['code' => 'catalog_bank']);
        FinancialAccount::factory()->for($user)->create(['bank' => 'catalog_bank']);
        FinancialAccount::factory()->create(['bank' => 'catalog_bank']);

        $this->actingAs($user)->get(route('banks.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('banks.0.accounts_count', 1));
    }
}
