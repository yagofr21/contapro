<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\SavingsPot;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SavingsPot> */
class SavingsPotFactory extends Factory
{
    protected $model = SavingsPot::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'account_id' => fn (array $attributes) => FinancialAccount::factory()->create(['user_id' => $attributes['user_id']])->id,
            'category_id' => null,
            'cdi_percentage' => '100.000',
            'tax_rate' => '0.00',
            'is_automatic' => true,
            'accrued_through' => now()->subDay()->toDateString(),
        ];
    }
}
