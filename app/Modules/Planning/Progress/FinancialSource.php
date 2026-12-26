<?php

namespace App\Modules\Planning\Progress;

use App\Models\User;
use App\Modules\Finance\Queries\FinancialGoalQuery;
use Carbon\CarbonImmutable;

/**
 * Lê o saldo das metas financeiras pelo serviço original. Nada é copiado nem lançado aqui.
 */
final class FinancialSource
{
    public function __construct(private readonly FinancialGoalQuery $goals) {}

    /**
     * Metas sem conta ativa no escopo ficam de fora: ausência de fonte não vira saldo zero.
     *
     * @param  list<int>  $ids
     * @return array<int, array{saved: string, target: string, source: array{goal_id: int, name: string, scope: string, currency: string, date: string}}>
     */
    public function read(User $user, array $ids, CarbonImmutable $date): array
    {
        $balances = [];

        foreach ($this->goals->forUser($user, $date->toDateString(), $ids) as $row) {
            if ($row['account_names'] === []) {
                continue;
            }

            $balances[$row['id']] = [
                'saved' => $row['saved_amount'],
                'target' => $row['target_amount'],
                'source' => [
                    'goal_id' => $row['id'],
                    'name' => $row['name'],
                    'scope' => $row['account_names'] === null ? 'todas as contas em '.$row['currency'] : implode(', ', $row['account_names']),
                    'currency' => $row['currency'],
                    'date' => $date->toDateString(),
                ],
            ];
        }

        return $balances;
    }
}
