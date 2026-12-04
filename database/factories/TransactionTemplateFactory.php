<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\TransactionTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransactionTemplate> */
class TransactionTemplateFactory extends Factory
{
    protected $model = TransactionTemplate::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'type' => 'income',
            'account_id' => fn (array $attributes) => FinancialAccount::factory()->create(['user_id' => $attributes['user_id']])->id,
        ];
    }
}
