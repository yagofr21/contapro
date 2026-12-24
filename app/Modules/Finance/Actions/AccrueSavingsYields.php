<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\SavingsPot;
use App\Modules\Finance\Queries\AccountBalanceQuery;
use App\Modules\Finance\Support\SavingsYieldMath;
use App\Modules\MarketData\Providers\BcbCdiRateProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AccrueSavingsYields
{
    public function __construct(
        private readonly BcbCdiRateProvider $rates,
        private readonly AccountBalanceQuery $balance,
        private readonly CreateTransaction $createTransaction,
    ) {}

    /**
     * Records the estimated yield of every published CDI date before today.
     * Idempotent: accrued_through advances with each date, under a row lock, so
     * late publications are caught up and no date is recorded twice.
     *
     * @return int The number of transactions created.
     */
    public function handle(?CarbonImmutable $today = null): int
    {
        $yesterday = ($today ?? CarbonImmutable::now('America/Sao_Paulo'))->startOfDay()->subDay();
        $pots = SavingsPot::query()
            ->where('is_automatic', true)
            ->whereNotNull('cdi_percentage')
            ->whereDate('accrued_through', '<', $yesterday->toDateString())
            ->whereHas('account', fn (Builder $account) => $account->where('is_archived', false))
            ->get();

        if ($pots->isEmpty()) {
            return 0;
        }

        $since = CarbonImmutable::parse((string) $pots->min(fn (SavingsPot $pot): string => $pot->accrued_through->toDateString()));
        $rates = $this->rates->between($since->addDay(), $yesterday);
        $created = 0;

        foreach ($pots as $pot) {
            foreach ($rates as $date => $rate) {
                $created += (int) $this->accrue($pot->id, $date, $rate);
            }
        }

        return $created;
    }

    /** @param numeric-string $rate */
    private function accrue(int $potId, string $date, string $rate): bool
    {
        return DB::transaction(function () use ($potId, $date, $rate): bool {
            $pot = SavingsPot::query()->lockForUpdate()->find($potId);
            if ($pot === null || ! $pot->is_automatic || $pot->cdi_percentage === null
                || $pot->accrued_through->toDateString() >= $date) {
                return false;
            }

            $pot->update(['accrued_through' => $date]);
            $amount = SavingsYieldMath::daily(
                $this->balance->through($pot->account, $date),
                $rate,
                $pot->cdi_percentage,
                $pot->tax_rate,
            );
            if (bccomp($amount, '0', 2) <= 0) {
                return false;
            }

            $this->createTransaction->handle($pot->user, [
                'type' => TransactionType::Income->value,
                'account_id' => $pot->account_id,
                'category_id' => $pot->category_id,
                'amount' => $amount,
                'transaction_date' => $date,
                'description' => 'Rendimento estimado pelo CDI',
            ]);

            return true;
        });
    }
}
