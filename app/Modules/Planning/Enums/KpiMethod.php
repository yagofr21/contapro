<?php

namespace App\Modules\Planning\Enums;

enum KpiMethod: string
{
    case Occurrences = 'occurrences';
    case Sum = 'sum';
    case FinancialBalance = 'financial_balance';
    case Milestones = 'milestones';
    case Baseline = 'baseline';
    case Range = 'range';
    case RemainingPerMonth = 'remaining_per_month';
    case OverdueMilestones = 'overdue_milestones';
    case MeasuredDays = 'measured_days';
    case Average = 'average';

    public function label(): string
    {
        return match ($this) {
            self::Occurrences => 'Ações concluídas ÷ previstas',
            self::Sum => 'Soma líquida dos registros',
            self::FinancialBalance => 'Saldo da meta financeira ÷ alvo',
            self::Milestones => 'Peso das etapas concluídas',
            self::Baseline => 'Avanço do valor inicial ao alvo',
            self::Range => 'Dias dentro da faixa',
            self::RemainingPerMonth => 'Valor restante por mês',
            self::OverdueMilestones => 'Etapas vencidas',
            self::MeasuredDays => 'Dias medidos',
            self::Average => 'Média dos registros',
        };
    }

    /** De onde vem o valor, em texto para a interface. */
    public function source(): string
    {
        return match ($this) {
            self::Occurrences => 'Ações que você marcou como concluídas',
            self::Sum, self::Baseline, self::Range => 'Valores que você registrou neste indicador',
            self::FinancialBalance => 'Saldo das contas da meta financeira',
            self::Milestones, self::OverdueMilestones => 'Etapas do projeto',
            self::RemainingPerMonth, self::MeasuredDays, self::Average => 'Calculado a partir do indicador principal',
        };
    }

    public function acceptsMeasurements(): bool
    {
        return in_array($this, [self::Sum, self::Baseline, self::Range], true);
    }

    /** Métodos que podem ser o indicador principal de uma meta. */
    public function canBePrimary(): bool
    {
        return in_array($this, [self::Occurrences, self::Sum, self::FinancialBalance, self::Milestones, self::Baseline, self::Range], true);
    }

    /**
     * Métodos que a pessoa escolhe ao montar um indicador. O saldo financeiro só existe com uma meta vinculada.
     *
     * @return list<self>
     */
    public static function selectable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $method): bool => $method !== self::FinancialBalance));
    }

    /**
     * Métodos do indicador principal com os quais este indicador derivado funciona.
     *
     * @return list<self>|null
     */
    public function requiresPrimary(): ?array
    {
        return match ($this) {
            self::RemainingPerMonth => [self::Sum, self::FinancialBalance],
            self::OverdueMilestones => [self::Milestones],
            self::MeasuredDays, self::Average => [self::Baseline, self::Range],
            default => null,
        };
    }
}
