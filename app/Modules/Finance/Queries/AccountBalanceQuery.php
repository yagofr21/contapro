<?php

namespace App\Modules\Finance\Queries;

use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\FinancialAccount;

class AccountBalanceQuery
{
    /** @return numeric-string */
    public function through(FinancialAccount $account, string $date): string
    {
        $total = fn (TransactionType ...$types): string => bcadd((string) $account->transactions()
            ->whereDate('transaction_date', '<=', $date)
            ->whereIn('type', array_column($types, 'value'))
            ->sum('amount'), '0', 4);

        return bcsub(
            bcadd((string) $account->initial_balance, $total(TransactionType::Income, TransactionType::TransferIn), 4),
            $total(TransactionType::Expense, TransactionType::TransferOut),
            4,
        );
    }
}
