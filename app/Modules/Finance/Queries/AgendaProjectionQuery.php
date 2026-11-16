<?php

namespace App\Modules\Finance\Queries;

use App\Models\User;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\ExpectedIncome;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\Installment;
use App\Modules\Finance\Models\TransactionSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AgendaProjectionQuery
{
    /**
     * Build the agenda of upcoming recurring/installment events together with a
     * projected balance per account over the given horizon.
     *
     * @return array{
     *     events: Collection<int, array<string, mixed>>,
     *     projection: Collection<int, array{
     *         id: int,
     *         name: string,
     *         currency: string,
     *         balance: string,
     *         projected_balance: string,
     *     }>,
     *     horizonDays: int,
     *     asOf: string,
     *     horizonEnd: string,
     * }
     */
    public function forUser(User $user, int $horizonDays = 60): array
    {
        $today = CarbonImmutable::now($user->timezone ?? config('app.timezone'))->startOfDay();
        $horizonEnd = $today->addDays($horizonDays);

        $events = $this->eventsForUser($user, $today, $horizonEnd);

        $currentBalances = $this->currentBalances($user, $today);
        $projection = $this->projectBalances($currentBalances, $events);

        return [
            'events' => $events,
            'projection' => $projection,
            'horizonDays' => $horizonDays,
            'asOf' => $today->toDateString(),
            'horizonEnd' => $horizonEnd->toDateString(),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function eventsForUser(User $user, CarbonImmutable $today, CarbonImmutable $horizonEnd): Collection
    {
        return collect()
            ->merge($this->transactionEvents($user, $today, $horizonEnd))
            ->merge($this->scheduleEvents($user, $today, $horizonEnd))
            ->merge($this->installmentEvents($user, $today, $horizonEnd))
            ->merge($this->expectedIncomeEvents($user, $today, $horizonEnd))
            ->sortBy(fn (array $event): string => $event['date'])
            ->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function transactionEvents(User $user, CarbonImmutable $today, CarbonImmutable $horizonEnd): Collection
    {
        $events = $user->transactions()->with(['account:id,name,currency', 'category:id,name'])
            ->whereDate('transaction_date', '>', $today->toDateString())
            ->whereDate('transaction_date', '<=', $horizonEnd->toDateString())
            ->get()->map(fn ($transaction): array => [
                'date' => $transaction->transaction_date->format('Y-m-d'),
                'kind' => 'transaction',
                'type' => $transaction->type->value,
                'amount' => $transaction->amount,
                'account_id' => $transaction->account_id,
                'account_name' => $transaction->account?->name,
                'currency' => $transaction->account?->currency->value,
                'category_id' => $transaction->category_id,
                'forecast_nature' => $transaction->forecast_nature,
                'installment_id' => $transaction->installment_id,
                'category_name' => $transaction->category?->name,
                'description' => $transaction->description,
                'frequency' => null,
            ]);

        /** @var Collection<int, array<string, mixed>> $events */
        return $events;
    }

    /** @return Collection<int, array<string, mixed>> */
    private function scheduleEvents(User $user, CarbonImmutable $today, CarbonImmutable $horizonEnd): Collection
    {
        $events = collect();

        $user->transactionSchedules()
            ->with([
                'account' => fn ($query) => $query->withTrashed()->select(['id', 'name', 'currency']),
                'destinationAccount' => fn ($query) => $query->withTrashed()->select(['id', 'name', 'currency']),
                'category:id,name,color',
            ])
            ->where('is_active', true)
            ->get()
            ->each(function (TransactionSchedule $schedule) use ($events, $horizonEnd): void {
                $cursor = $schedule->next_run_date->toImmutable();

                while ($cursor->lte($horizonEnd)) {
                    if ($schedule->ends_on !== null && $cursor->gt(CarbonImmutable::parse($schedule->ends_on))) {
                        break;
                    }

                    $events->push([
                        'date' => $cursor->format('Y-m-d'),
                        'kind' => 'schedule',
                        'type' => $schedule->type->value,
                        'amount' => $schedule->amount,
                        'account_id' => $schedule->account_id,
                        'account_name' => $schedule->account?->name,
                        'currency' => $schedule->account?->currency->value,
                        'category_id' => $schedule->category_id,
                        'category_name' => $schedule->category?->name,
                        'description' => $schedule->description,
                        'frequency' => $schedule->frequency->value,
                    ]);

                    if ($schedule->type === TransactionType::TransferOut) {
                        $events->push([
                            ...$events->last(),
                            'type' => TransactionType::TransferIn->value,
                            'account_id' => $schedule->destination_account_id,
                            'account_name' => $schedule->destinationAccount?->name,
                            'currency' => $schedule->destinationAccount?->currency->value,
                        ]);
                    }

                    $cursor = $schedule->frequency->advance($cursor);
                }
            });

        return $events;
    }

    /** @return Collection<int, array<string, mixed>> */
    private function installmentEvents(User $user, CarbonImmutable $today, CarbonImmutable $horizonEnd): Collection
    {
        $events = collect();

        $user->installments()
            ->with([
                'account' => fn ($query) => $query->withTrashed()->select(['id', 'name', 'currency']),
                'category:id,name,color',
            ])
            ->where('remaining_count', '>', 0)
            ->get()
            ->each(function (Installment $installment) use ($events, $horizonEnd): void {
                $cursor = $installment->next_due_date->toImmutable();
                $paid = $installment->total_count - $installment->remaining_count;

                for ($i = 0; $i < $installment->remaining_count; $i++) {
                    if ($cursor->gt($horizonEnd)) {
                        break;
                    }

                    $events->push([
                        'date' => $cursor->format('Y-m-d'),
                        'kind' => 'installment',
                        'type' => $installment->type->value,
                        'amount' => $installment->amountForOrdinal($paid + $i + 1),
                        'account_id' => $installment->account_id,
                        'account_name' => $installment->account?->name,
                        'currency' => $installment->account?->currency->value,
                        'category_id' => $installment->category_id,
                        'category_name' => $installment->category?->name,
                        'description' => $installment->description,
                        'frequency' => 'monthly',
                    ]);

                    $cursor = $cursor->addMonthNoOverflow();
                }
            });

        return $events;
    }

    /**
     * @return Collection<int, array{
     *     date: non-falsy-string,
     *     kind: 'expected_income',
     *     type: 'income',
     *     amount: numeric-string,
     *     account_id: int,
     *     account_name: string|null,
     *     category_name: string|null,
     *     description: string,
     *     frequency: null,
     * }>
     */
    private function expectedIncomeEvents(User $user, CarbonImmutable $today, CarbonImmutable $horizonEnd): Collection
    {
        $events = collect();

        $user->expectedIncomes()
            ->with([
                'account' => fn ($query) => $query->withTrashed()->select(['id', 'name', 'currency']),
                'category:id,name,color',
            ])
            ->whereNull('received_at')
            ->whereDate('expected_date', '>=', $today->toDateString())
            ->whereDate('expected_date', '<=', $horizonEnd->toDateString())
            ->orderBy('expected_date')
            ->orderBy('id')
            ->get()
            ->each(function (ExpectedIncome $income) use ($events): void {
                $events->push([
                    'date' => $income->expected_date->format('Y-m-d'),
                    'kind' => 'expected_income',
                    'type' => TransactionType::Income->value,
                    'amount' => $income->amount,
                    'account_id' => $income->account_id,
                    'account_name' => $income->account?->name,
                    'currency' => $income->currency->value,
                    'category_id' => $income->category_id,
                    'category_name' => $income->category?->name,
                    'description' => $income->description,
                    'frequency' => null,
                ]);
            });

        return $events;
    }

    /**
     * @return Collection<int, array{
     *     id: int,
     *     name: string,
     *     currency: string,
     *     balance: string,
     * }>
     */
    private function currentBalances(User $user, CarbonImmutable $today): Collection
    {
        return $user->financialAccounts()
            ->withSum([
                'transactions as credits' => fn ($query) => $query->whereDate('transaction_date', '<=', $today->toDateString())->whereIn('type', [
                    TransactionType::Income->value,
                    TransactionType::TransferIn->value,
                ]),
            ], 'amount')
            ->withSum([
                'transactions as debits' => fn ($query) => $query->whereDate('transaction_date', '<=', $today->toDateString())->whereIn('type', [
                    TransactionType::Expense->value,
                    TransactionType::TransferOut->value,
                ]),
            ], 'amount')
            ->orderBy('is_archived')
            ->orderBy('name')
            ->get()
            ->map(fn (FinancialAccount $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'currency' => $this->stringify($account->currency->value),
                'balance' => $this->stringify(bcsub(
                    bcadd((string) $account->initial_balance, (string) ($account->credits ?? 0), 4),
                    (string) ($account->debits ?? 0),
                    4,
                )),
            ]);
    }

    /**
     * Compute the projected balance per account by applying the net effect of
     * the upcoming events to the current balance.
     *
     * @param Collection<int, array{
     *     id: int,
     *     name: string,
     *     currency: string,
     *     balance: string,
     * }> $currentBalances
     * @param  Collection<int, array<string, mixed>>  $events
     * @return Collection<int, array{
     *     id: int,
     *     name: string,
     *     currency: string,
     *     balance: string,
     *     projected_balance: string,
     * }>
     */
    private function projectBalances(Collection $currentBalances, Collection $events): Collection
    {
        $projection = [];

        foreach ($currentBalances->all() as $account) {
            /** @var array{id: int, name: string, currency: string, balance: string} $account */
            $net = $events->filter(fn (array $event): bool => $event['account_id'] === $account['id'])
                ->reduce(fn (string $carry, array $event): string => bcadd(
                    $carry,
                    in_array($event['type'], [TransactionType::Income->value, TransactionType::TransferIn->value], true)
                        ? $event['amount']
                        : bcmul($event['amount'], '-1', 4),
                    4,
                ), '0');

            $projection[] = [
                'id' => $account['id'],
                'name' => $account['name'],
                'currency' => $account['currency'],
                'balance' => $this->stringify($account['balance']),
                'projected_balance' => $this->stringify(bcadd($account['balance'], $net, 4)),
            ];
        }

        return collect($projection);
    }

    private function stringify(mixed $value): string
    {
        return (string) $value;
    }
}
