<?php

namespace App\Modules\Finance\Queries;

use App\Models\User;
use App\Modules\Finance\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FinancialForecastQuery
{
    private const CASH_TYPES = ['cash', 'checking', 'savings'];

    public function __construct(
        private readonly AccountSummaryQuery $accounts,
        private readonly AgendaProjectionQuery $agenda,
        private readonly CreditCardSummaryQuery $cards,
    ) {}

    /** @return array<string, mixed> */
    public function forUser(User $user, string $currency, int $history): array
    {
        $history = in_array($history, [3, 6, 12], true) ? $history : 3;
        $today = CarbonImmutable::today($user->timezone ?? config('app.timezone'));
        $start = $today->startOfMonth();
        $end = $start->addMonths(24)->endOfMonth()->startOfDay();
        $accountRows = $this->accounts->forUser($user, $today->toDateString())->where('currency', $currency);
        $cash = $accountRows->whereIn('type', self::CASH_TYPES)->keyBy('id');
        $cards = $accountRows->where('type', 'credit_card')->keyBy('id');
        $openingBalance = $this->total($cash, 'balance');

        $transactions = $user->transactions()->with('category:id,name')
            ->whereIn('account_id', $cash->keys()->merge($cards->keys()))
            ->where('transaction_date', '>=', $start->subMonths($history)->toDateString())
            ->where('transaction_date', '<=', $today->toDateString())
            ->whereIn('type', ['income', 'expense'])->orderBy('transaction_date')->orderBy('id')->get();
        $historyStart = $start->subMonths($history)->max($this->firstCompleteMonth($user, $cash->keys()->merge($cards->keys()), $start));
        $historyCount = (int) $historyStart->diffInMonths($start);
        $historical = $transactions->filter(fn (Transaction $row) => $row->transaction_date->toDateString() >= $historyStart->toDateString()
            && $row->transaction_date->toDateString() < $start->toDateString());
        $realized = $transactions->filter(fn (Transaction $row) => $row->transaction_date->toDateString() >= $start->toDateString());
        $discretionary = fn (Transaction $row): bool => $row->installment_id === null && $row->forecast_nature === null;

        $incomeRows = fn (Collection $rows): Collection => $rows->filter(fn (Transaction $row): bool => $row->type->value === 'income' && $cash->has($row->account_id) && $row->forecast_nature !== 'refund');
        $expenseRows = fn (Collection $rows): Collection => $rows->filter(fn (Transaction $row): bool => $row->type->value === 'expense');
        $groupCategories = fn (Collection $rows): Collection => $rows->groupBy(fn (Transaction $row): int => $row->category_id ?? 0);

        $historicIncome = $incomeRows($historical);
        $historicExpenses = $expenseRows($historical);
        $averageIncome = $this->average($this->total($historicIncome, 'amount'), $historyCount);
        $averageExpenses = $this->average($this->total($historicExpenses, 'amount'), $historyCount);
        $incomeFallback = $groupCategories($historicIncome->filter($discretionary));
        $expenseFallback = $groupCategories($historicExpenses->filter($discretionary));
        $incomeRealized = $groupCategories($incomeRows($realized)->filter($discretionary));
        $expenseRealized = $groupCategories($expenseRows($realized)->filter($discretionary));
        $events = $this->agenda->eventsForUser($user, $today, $end)->filter(fn (array $event): bool => $event['currency'] === $currency
            && ($cash->has($event['account_id']) || $cards->has($event['account_id']))
            && in_array($event['type'], ['income', 'expense'], true)
            && ! ($cards->has($event['account_id']) && $event['type'] === 'income'))
            ->groupBy(fn (array $event): string => max(substr($event['date'], 0, 7), $start->format('Y-m')));

        $cardSchedules = $events->flatten(1)->filter(fn (array $event): bool => $event['kind'] === 'schedule' && $cards->has($event['account_id']));
        $cardForecast = $this->cards->forecastPayments($user, $cards->keys()->all(), $cash->keys()->all(), $today, $end, $cardSchedules);
        $invoiceMonths = collect($cardForecast['cash_flows'])->groupBy(fn (array $row): string => max(substr($row['date'], 0, 7), $start->format('Y-m')));

        $historyGroups = $historical->groupBy(fn (Transaction $row): string => $row->transaction_date->format('Y-m'));
        $monthlyHistory = [];
        for ($month = $historyStart; $month->lt($start); $month = $month->addMonth()) {
            $key = $month->format('Y-m');
            $rows = $historyGroups->get($key, collect());
            $income = $this->total($incomeRows($rows), 'amount');
            $expenses = $this->total($expenseRows($rows), 'amount');
            $monthlyHistory[$key] = ['income' => $income, 'expenses' => $expenses, 'expense_percentage' => $this->percentage($expenses, $income)];
        }

        $months = [];
        $balance = $openingBalance;
        for ($index = 0; $index <= 24; $index++) {
            $date = $start->addMonths($index);
            $key = $date->format('Y-m');
            $partial = $index === 0;
            $fraction = $partial ? bcdiv((string) ($date->daysInMonth - $today->day), (string) $date->daysInMonth, 8) : '1';
            $monthEvents = $events->get($key, collect());
            $monthlyReceipts = $monthEvents->where('type', 'income');
            $monthlyIncome = $monthlyReceipts->filter(fn (array $row): bool => ($row['forecast_nature'] ?? null) !== 'refund');
            $refunds = $this->total($monthlyReceipts->diffKeys($monthlyIncome), 'amount');
            $monthlyExpenses = $monthEvents->where('type', 'expense');
            $cashExpenses = $monthlyExpenses->filter(fn (array $row): bool => $cash->has($row['account_id']));
            $projectedIncome = $this->total($monthlyIncome, 'amount');
            $incomeEstimate = $this->estimates($incomeFallback, $monthlyIncome, $historyCount, $fraction, $partial ? $incomeRealized : collect());
            $variableRows = $this->estimates($expenseFallback, $monthlyExpenses, $historyCount, $fraction, $partial ? $expenseRealized : collect());
            $variable = $this->total($variableRows, 'amount');
            $income = bcadd($projectedIncome, $this->total($incomeEstimate, 'amount'), 4);
            $recurringRows = $monthlyExpenses->filter(fn (array $row): bool => $row['kind'] === 'schedule' || (($row['forecast_nature'] ?? null) === 'recurring' && ($row['installment_id'] ?? null) === null));
            $recurring = $this->total($recurringRows, 'amount');
            $installmentRows = $monthlyExpenses->filter(fn (array $row): bool => $row['kind'] === 'installment' || ($row['installment_id'] ?? null) !== null);
            $installments = $this->total($installmentRows, 'amount');
            $scheduled = $this->total($monthlyExpenses->where('kind', 'transaction')->diffKeys($recurringRows)->diffKeys($installmentRows), 'amount');
            $committed = bcadd($recurring, $installments, 4);
            $trendExpenses = bcadd(bcadd($committed, $scheduled, 4), $variable, 4);
            $invoice = $this->total($invoiceMonths->get($key, collect()), 'amount');
            $expenses = bcadd(bcadd($this->total($cashExpenses, 'amount'), $invoice, 4), $variable, 4);
            $cashIncome = bcadd($income, $refunds, 4);
            $net = bcsub($cashIncome, $expenses, 4);
            $balance = bcadd($balance, $net, 4);

            $months[] = [
                'month' => $key, 'partial' => $partial, 'income' => $cashIncome, 'trend_income' => $income, 'refunds' => $refunds, 'income_estimate' => $this->total($incomeEstimate, 'amount'),
                'expenses' => $expenses, 'net' => $net, 'balance' => $balance, 'invoice' => $invoice,
                'recurring' => $recurring, 'installments' => $installments, 'committed' => $committed, 'scheduled' => $scheduled,
                'variable' => $variable, 'trend_expenses' => $trendExpenses,
                'margin' => bcsub($income, $trendExpenses, 4),
                'commitment_percentage' => $this->percentage($committed, $income),
                'details' => $monthlyExpenses->concat($variableRows)->map(fn (array $row): array => [
                    'description' => $row['description'], 'category' => $row['category_name'] ?? 'Sem categoria',
                    'amount' => $row['amount'], 'kind' => $row['kind'], 'date' => $row['date'],
                ])->values()->all(),
            ];
        }

        return [
            'currency' => $currency, 'history_window' => $history, 'as_of' => $today->toDateString(),
            'history_count' => $historyCount, 'history_start' => $historyCount > 0 ? $historyStart->toDateString() : null,
            'history_end' => $start->subDay()->toDateString(),
            'average_income' => $averageIncome, 'average_expenses' => $averageExpenses,
            'expense_history' => [
                'recurring' => $this->average($this->total($historicExpenses->whereNull('installment_id')->where('forecast_nature', 'recurring'), 'amount'), $historyCount),
                'installments' => $this->average($this->total($historicExpenses->whereNotNull('installment_id'), 'amount'), $historyCount),
                'variable' => $this->average($this->total($historicExpenses->filter($discretionary), 'amount'), $historyCount),
                'extraordinary' => $this->average($this->total($historicExpenses->whereNull('installment_id')->where('forecast_nature', 'extraordinary'), 'amount'), $historyCount),
            ],
            'extraordinary_income' => $this->total($historicIncome->where('forecast_nature', 'extraordinary'), 'amount'),
            'extraordinary_expenses' => $this->total($historicExpenses->where('forecast_nature', 'extraordinary'), 'amount'),
            'opening_balance' => $openingBalance, 'months' => $months,
            'reliefs' => $this->reliefs($user, $cash->keys()->all(), $cardForecast['open_installments'], $start),
            'history' => $monthlyHistory,
        ];
    }

    /**
     * @param  list<int>  $cashIds
     * @param  array<int, list<array{date: string, amount: string}>>  $cardInstallments
     * @return list<array<string, mixed>>
     */
    private function reliefs(User $user, array $cashIds, array $cardInstallments, CarbonImmutable $start): array
    {
        return $user->installments()->where('type', 'expense')
            ->where(fn ($query) => $query->where(fn ($cash) => $cash->whereIn('account_id', $cashIds)->where('remaining_count', '>', 0))
                ->orWhereIn('id', array_keys($cardInstallments)))
            ->orderBy('id')->get()
            ->map(function ($series) use ($cardInstallments, $start): array {
                $cardRows = $cardInstallments[$series->id] ?? null;
                $remaining = $cardRows === null ? $series->remaining_count : count($cardRows);
                if ($cardRows === null) {
                    $next = $series->next_due_date->toDateString();
                    $lastDate = $series->next_due_date->toImmutable();
                    for ($index = 1; $index < $remaining; $index++) {
                        $lastDate = $lastDate->addMonthNoOverflow();
                    }
                    $last = $lastDate->toDateString();
                    $outstanding = $series->totalRemainingValue();
                } else {
                    $dates = array_column($cardRows, 'date');
                    $next = min($dates);
                    $last = max($dates);
                    $outstanding = $this->total($cardRows, 'amount');
                }

                return [
                    'id' => $series->id, 'description' => $series->description,
                    'amount' => $series->amountForOrdinal($series->total_count),
                    'total' => $series->total_count, 'paid' => max(0, $series->total_count - $remaining), 'remaining' => $remaining,
                    'next_date' => $next, 'ends_on' => $last, 'month' => max(substr($last, 0, 7), $start->format('Y-m')),
                    'outstanding' => $outstanding, 'card' => $cardRows !== null,
                ];
            })->sortBy('ends_on')->values()->all();
    }

    /** @param Collection<int, int> $ids */
    private function firstCompleteMonth(User $user, Collection $ids, CarbonImmutable $fallback): CarbonImmutable
    {
        $firstAccount = $user->financialAccounts()->whereIn('id', $ids)->min('created_at');
        $firstTransaction = $user->transactions()->whereIn('account_id', $ids)->whereIn('type', ['income', 'expense'])->min('transaction_date');
        $dates = array_filter([$firstAccount, $firstTransaction]);
        if ($dates === []) {
            return $fallback;
        }

        $first = CarbonImmutable::parse(min($dates), $fallback->getTimezone());

        return ($first->day === 1 ? $first->startOfMonth() : $first->addMonthNoOverflow()->startOfMonth())->min($fallback);
    }

    /**
     * @param  Collection<int|string, Collection<int, mixed>>  $groups
     * @param  Collection<int, covariant array<string, mixed>>  $known
     * @param  Collection<int|string, Collection<int, mixed>>  $realized
     * @return Collection<int, covariant array{amount: string, kind: string, date: null, description: string, category_name: string|null}>
     */
    private function estimates(Collection $groups, Collection $known, int $months, string $fraction, Collection $realized): Collection
    {
        $known = $known->whereIn('kind', ['transaction', 'expected_income'])
            ->filter(fn (array $row): bool => ($row['forecast_nature'] ?? null) === null && ($row['installment_id'] ?? null) === null)->groupBy(fn (array $row): int => $row['category_id'] ?? 0);

        return $groups->map(function (Collection $rows, int $category) use ($known, $months, $fraction, $realized): array {
            $average = $this->average($this->total($rows, 'amount'), $months);
            $prorated = bcmul($average, $fraction, 4);
            $available = bcsub($average, $this->total($realized->get($category, collect()), 'amount'), 4);
            $estimate = bccomp($prorated, $available, 4) > 0 ? $available : $prorated;
            $remaining = bcsub($estimate, $this->total($known->get($category, collect()), 'amount'), 4);

            /** @var Transaction $first */
            $first = $rows->first();

            return [
                'amount' => bccomp($remaining, '0', 4) > 0 ? $remaining : '0.0000',
                'kind' => 'estimate', 'date' => null, 'description' => 'Estimativa histórica',
                'category_name' => $first->category?->name,
            ];
        })->filter(fn (array $row): bool => bccomp($row['amount'], '0', 4) > 0)->values();
    }

    /** @param iterable<mixed> $rows */
    private function total(iterable $rows, string $key): string
    {
        $sum = '0.0000';
        foreach ($rows as $row) {
            $sum = bcadd($sum, (string) data_get($row, $key), 4);
        }

        return $sum;
    }

    private function average(string $amount, int $months): string
    {
        return $months > 0 ? bcdiv($amount, (string) $months, 4) : '0.0000';
    }

    private function percentage(string $amount, string $base): ?string
    {
        return bccomp($base, '0', 4) > 0 ? bcdiv(bcmul($amount, '100', 4), $base, 2) : null;
    }
}
