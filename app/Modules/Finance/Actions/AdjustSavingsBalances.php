<?php

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\SavingsPot;
use App\Modules\Finance\Queries\AccountBalanceQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AdjustSavingsBalances
{
    public function __construct(
        private readonly AccountBalanceQuery $balance,
        private readonly CreateTransaction $createTransaction,
    ) {}

    /**
     * Records the difference between each balance shown by the bank and the
     * current one. The informed balance already contains the yield of every
     * previous date, so automatic accrual resumes from today.
     *
     * @param  list<array{savings_pot_id: int, balance: numeric-string}>  $balances
     * @return int The number of transactions created.
     */
    public function handle(User $user, array $balances, CarbonImmutable $today): int
    {
        return DB::transaction(function () use ($user, $balances, $today): int {
            $created = 0;

            foreach (collect($balances)->sortBy('savings_pot_id') as $entry) {
                $pot = SavingsPot::query()->whereBelongsTo($user)->lockForUpdate()->findOrFail($entry['savings_pot_id']);
                $difference = bcsub($entry['balance'], $this->balance->through($pot->account, $today->toDateString()), 4);

                $yesterday = $today->subDay()->toDateString();
                if ($pot->accrued_through->toDateString() < $yesterday) {
                    $pot->update(['accrued_through' => $yesterday]);
                }

                $direction = bccomp($difference, '0', 4);
                if ($direction === 0) {
                    continue;
                }

                $this->createTransaction->handle($user, [
                    'type' => ($direction > 0 ? TransactionType::Income : TransactionType::Expense)->value,
                    'account_id' => $pot->account_id,
                    'category_id' => $direction > 0 ? $pot->category_id : null,
                    'amount' => $direction > 0 ? $difference : bcsub('0', $difference, 4),
                    'transaction_date' => $today->toDateString(),
                    'description' => $direction > 0 ? 'Rendimento conferido pelo saldo' : 'Ajuste de saldo da caixinha',
                ]);
                $created++;
            }

            return $created;
        });
    }
}
