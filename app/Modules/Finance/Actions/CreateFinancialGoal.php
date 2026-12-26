<?php

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Models\FinancialGoal;
use Illuminate\Support\Facades\DB;

class CreateFinancialGoal
{
    /** @param array<string, mixed> $data */
    public function handle(User $user, array $data): FinancialGoal
    {
        return DB::transaction(function () use ($user, $data): FinancialGoal {
            $additionalIds = $data['additional_account_ids'] ?? [];
            unset($data['additional_account_ids']);
            $goal = $user->financialGoals()->create($data);
            $goal->additionalAccounts()->sync($additionalIds);

            return $goal;
        });
    }
}
