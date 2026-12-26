<?php

namespace App\Modules\Planning\Progress;

use App\Models\User;
use App\Modules\Planning\Models\Goal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Carrega metas com tudo o que os cálculos precisam, em um número fixo de consultas.
 */
final class GoalProgress
{
    public const array RELATIONS = ['user', 'track.priorities', 'versions', 'kpis.versions', 'kpis.measurements', 'occurrences', 'milestones', 'steps.checks'];

    public function __construct(private readonly KpiCalculator $calculator, private readonly FinancialSource $financial) {}

    /**
     * @param  (callable(Builder<Goal>): mixed)|null  $constrain
     * @return Collection<int, Goal>
     */
    public function load(User $user, ?callable $constrain = null): Collection
    {
        $query = Goal::query()->whereBelongsTo($user)->with(self::RELATIONS)->orderBy('id');

        if ($constrain !== null) {
            $constrain($query);
        }

        return $query->get();
    }

    /**
     * Saldos das metas financeiras vinculadas, lidos uma vez para todo o conjunto.
     *
     * @param  iterable<Goal>  $goals
     * @return array<int, array<string, mixed>>
     */
    public function balances(User $user, iterable $goals, Week $week): array
    {
        $ids = [];
        foreach ($goals as $goal) {
            foreach ($goal->kpis as $kpi) {
                if ($kpi->financial_goal_id !== null) {
                    $ids[] = $kpi->financial_goal_id;
                }
            }
        }

        return $ids === [] ? [] : $this->financial->read($user, $ids, $week->cutoff());
    }

    /**
     * @param  array<int, array<string, mixed>>  $balances
     * @return array<int, KpiResult> indexado pelo id do indicador
     */
    public function results(Goal $goal, Week $week, array $balances): array
    {
        $results = [];

        foreach ($goal->kpis as $kpi) {
            $results[$kpi->id] = $this->calculator->calculate($goal, $kpi, $week, $balances);
        }

        return $results;
    }
}
