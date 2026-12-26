<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\FinancialGoal;
use Illuminate\Support\Facades\DB;

class UpdateFinancialGoal
{
    /** @param array<string, mixed> $data */
    public function handle(FinancialGoal $goal, array $data): FinancialGoal
    {
        return DB::transaction(function () use ($goal, $data): FinancialGoal {
            $additionalIds = $data['additional_account_ids'] ?? [];
            unset($data['additional_account_ids']);
            $goal->update($data);
            $goal->additionalAccounts()->sync($additionalIds);

            return $goal->refresh();
        });
    }
}
