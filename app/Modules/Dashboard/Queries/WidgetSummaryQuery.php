<?php

namespace App\Modules\Dashboard\Queries;

use App\Enums\Currency;
use App\Models\User;
use App\Modules\Dashboard\Models\WidgetDevice;
use App\Modules\Finance\Enums\BudgetPeriod;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\SavingsPot;
use App\Modules\Finance\Queries\AccountSummaryQuery;
use App\Modules\Finance\Queries\CreditCardSummaryQuery;
use App\Modules\Finance\Queries\FinancialGoalQuery;
use Carbon\CarbonImmutable;

/** Resumo em reais para o widget, com as definições do painel, exceto o patrimônio: só a soma das caixinhas. */
class WidgetSummaryQuery
{
    public function __construct(
        private AccountSummaryQuery $accounts,
        private CreditCardSummaryQuery $creditCards,
        private FinancialGoalQuery $goals,
    ) {}

    /**
     * @return array{
     *     currency: string,
     *     hide_values: bool,
     *     available_balance: string|null,
     *     current_invoices: string|null,
     *     financial_position: string|null,
     *     daily_budget: string|null,
     *     has_budget: bool,
     *     savings_rate: string|null,
     *     goal: array{name: string, progress: string}|null,
     *     updated_at: string
     * }
     */
    public function forDevice(WidgetDevice $device): array
    {
        $user = $device->user;
        $today = $user->today();
        $balances = $this->balances($user, $today);
        $dailyBudget = $this->dailyBudget($user, $today);
        $hidden = $device->hide_values;

        return [
            'currency' => Currency::BRL->value,
            'hide_values' => $hidden,
            'available_balance' => $hidden ? null : $balances['available'],
            'current_invoices' => $hidden ? null : $balances['invoices'],
            'financial_position' => $hidden ? null : $balances['position'],
            'daily_budget' => $hidden ? null : $dailyBudget,
            'has_budget' => $dailyBudget !== null,
            'savings_rate' => $this->savingsRate($user, $today),
            'goal' => $this->goal($user, $device->financial_goal_id),
            'updated_at' => $user->localNow()->toIso8601String(),
        ];
    }

    /** @return array{available: string, invoices: string, position: string} */
    private function balances(User $user, CarbonImmutable $today): array
    {
        $cards = $this->creditCards->forUser($user);
        $potAccountIds = SavingsPot::query()->whereBelongsTo($user)->pluck('account_id')->all();
        $available = $invoices = $position = '0.0000';

        foreach ($this->accounts->forUser($user, $today->toDateString())->where('currency', Currency::BRL->value) as $account) {
            if (! $account['is_archived'] && in_array($account['id'], $potAccountIds, true)) {
                $position = bcadd($position, $account['balance'], 4);
            }
            switch (FinancialAccountType::from($account['type'])) {
                case FinancialAccountType::Cash:
                case FinancialAccountType::Checking:
                case FinancialAccountType::Savings:
                    $available = bcadd($available, $account['balance'], 4);
                    break;
                case FinancialAccountType::CreditCard:
                    $invoices = bcadd($invoices, (string) ($cards[$account['id']]['current_invoice'] ?? '0'), 4);
                    break;
                case FinancialAccountType::Investment:
                    break;
            }
        }

        return [
            'available' => $available,
            'invoices' => $invoices,
            'position' => $position,
        ];
    }

    /** Percentual das receitas realizadas no mês que não foi gasto; nulo sem receitas. */
    private function savingsRate(User $user, CarbonImmutable $today): ?string
    {
        $total = fn (TransactionType $type): string => bcadd((string) $user->transactions()
            ->where('type', $type->value)
            ->whereRelation('account', 'currency', Currency::BRL->value)
            ->whereDate('transaction_date', '>=', $today->startOfMonth()->toDateString())
            ->whereDate('transaction_date', '<=', $today->toDateString())
            ->sum('amount'), '0', 4);
        $income = $total(TransactionType::Income);

        if (bccomp($income, '0', 4) !== 1) {
            return null;
        }

        return bcdiv(bcmul(bcsub($income, $total(TransactionType::Expense), 4), '100', 4), $income, 2);
    }

    /**
     * Quanto resta por dia, contando hoje, nos orçamentos vigentes. Se uma categoria tem
     * mais de um orçamento vigente, vale o mais restritivo. Nunca fica abaixo de zero.
     */
    private function dailyBudget(User $user, CarbonImmutable $today): ?string
    {
        /** @var array<int, numeric-string> $byCategory */
        $byCategory = [];

        foreach ($user->budgets()->whereDate('starts_on', '<=', $today->toDateString())->get() as $budget) {
            $endsOn = $this->endOf($budget);
            if ($endsOn->lt($today)) {
                continue;
            }
            $spent = bcadd((string) $user->transactions()
                ->where('type', TransactionType::Expense->value)
                ->where('category_id', $budget->category_id)
                ->whereRelation('account', 'currency', Currency::BRL->value)
                ->whereDate('transaction_date', '>=', $budget->starts_on->toDateString())
                ->whereDate('transaction_date', '<=', $endsOn->toDateString())
                ->sum('amount'), '0', 4);
            $days = (int) $today->diffInDays($endsOn) + 1;
            $perDay = bcdiv(bcsub($budget->limit_amount, $spent, 4), (string) $days, 4);
            $current = $byCategory[$budget->category_id] ?? null;
            $byCategory[$budget->category_id] = $current !== null && bccomp($current, $perDay, 4) === -1 ? $current : $perDay;
        }

        if ($byCategory === []) {
            return null;
        }
        $total = array_reduce($byCategory, fn (string $sum, string $perDay): string => bcadd($sum, $perDay, 4), '0.0000');

        return bccomp($total, '0', 4) === -1 ? '0.0000' : $total;
    }

    private function endOf(Budget $budget): CarbonImmutable
    {
        $start = CarbonImmutable::parse($budget->starts_on->toDateString());

        return match ($budget->period) {
            BudgetPeriod::Monthly => $start->endOfMonth()->startOfDay(),
            BudgetPeriod::Yearly => $start->endOfYear()->startOfDay(),
            BudgetPeriod::Custom => $budget->ends_on === null ? $start : CarbonImmutable::parse($budget->ends_on->toDateString()),
        };
    }

    /**
     * A meta escolhida ou, sem escolha, a de prazo mais próximo ainda não alcançada.
     *
     * @return array{name: string, progress: string}|null
     */
    private function goal(User $user, ?int $goalId): ?array
    {
        $goals = $this->goals->forUser($user, null, $goalId === null ? null : [$goalId]);
        $goal = collect($goals)->first(fn (array $goal): bool => $goalId !== null || ! $goal['is_achieved']);

        return $goal === null ? null : ['name' => $goal['name'], 'progress' => $goal['progress']];
    }
}
