<?php

namespace App\Modules\Planning\Support;

use App\Modules\Planning\Enums\KpiMethod;
use App\Modules\Planning\Models\Kpi;
use App\Modules\Planning\Progress\KpiResult;
use Carbon\CarbonImmutable;

/**
 * Textos de um indicador. Painel, detalhe e revisão mostram exatamente o mesmo conteúdo.
 */
final readonly class KpiView
{
    /** @param list<string> $notes */
    private function __construct(
        public string $name,
        public string $headline,
        public ?string $percent,
        public ?float $bar,
        public array $notes,
        public ?string $reason,
        public string $source,
    ) {}

    /** @return array{name: string, headline: string, percent: string|null, bar: float|null, notes: list<string>, reason: string|null, source: string} */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @param array<string, mixed> $row linha de indicador vinda do resumo da revisão */
    public static function fromSummary(array $row): self
    {
        $kpi = new Kpi(collect($row)->only(['name', 'method', 'unit', 'unit_label', 'currency'])->all());

        return self::make($kpi, KpiResult::fromArray($row['result']));
    }

    public static function make(Kpi $kpi, KpiResult $result): self
    {
        // A moeda acompanha a meta financeira, mesmo que ela mude depois do vínculo.
        if ($result->source !== null) {
            $kpi = (clone $kpi)->forceFill(['currency' => $result->source['currency']]);
        }

        $value = fn (?string $number): string => Format::value($number ?? '0', $kpi);
        $count = fn (?string $number): string => Format::number($number ?? '0');

        $headline = ! $result->hasData() ? ($kpi->method === KpiMethod::FinancialBalance ? 'Fonte indisponível' : 'Sem dados') : match ($kpi->method) {
            KpiMethod::Occurrences => $count($result->value).' de '.$count($result->target).' '.$kpi->unit_label,
            KpiMethod::Sum => $result->target === null ? $value($result->value) : $value($result->value).' de '.$value($result->target),
            KpiMethod::FinancialBalance => $value($result->value).' de '.$value($result->target),
            KpiMethod::Milestones => 'Peso '.$count($result->value).' de '.$count($result->target),
            KpiMethod::Baseline => $value($result->value).', alvo '.$value($result->target),
            KpiMethod::Range => $count($result->value).' de '.$count($result->target).' dias na faixa',
            KpiMethod::MeasuredDays => $count($result->value).' de '.$count($result->target).' dias',
            KpiMethod::OverdueMilestones => $result->value === '1' ? '1 etapa vencida' : $count($result->value).' etapas vencidas',
            KpiMethod::RemainingPerMonth => $value($result->value).($kpi->currency !== null ? ' por mês' : ''),
            KpiMethod::Average => $value($result->value),
        };

        return new self(
            name: $kpi->name,
            headline: $headline,
            percent: $result->ratio === null ? null : Format::percent($result->ratio),
            bar: $result->ratio === null ? null : $result->barWidth(),
            notes: self::notes($kpi, $result, $value),
            reason: $result->reason,
            source: $kpi->method->source(),
        );
    }

    /**
     * @param  callable(?string): string  $value
     * @return list<string>
     */
    private static function notes(Kpi $kpi, KpiResult $result, callable $value): array
    {
        $notes = [];
        $gap = $result->value !== null && $result->target !== null ? Decimal::of($result->target)->sub($result->value) : null;

        switch ($kpi->method) {
            case KpiMethod::Occurrences:
                if ($result->hasData()) {
                    $notes[] = $result->pending === 0 ? 'Previsto da semana completo' : ($result->pending === 1 ? 'Falta 1' : 'Faltam '.$result->pending);
                    if ($result->pace !== null && $result->pace !== '0') {
                        $notes[] = 'Previstas até aqui: '.$result->pace;
                    }
                }
                break;
            case KpiMethod::Sum:
            case KpiMethod::FinancialBalance:
                if ($gap !== null) {
                    $notes[] = match (true) {
                        $gap->compare(0) > 0 => 'Faltam '.$value((string) $gap),
                        $gap->compare(0) === 0 => 'Alvo atingido',
                        default => 'Acima do alvo em '.$value((string) $gap->mul(-1)),
                    };
                }
                if ($result->pace !== null && $result->value !== null) {
                    $difference = Decimal::of($result->value)->sub($result->pace);
                    $notes[] = 'Plano até aqui: '.$value($result->pace).match (true) {
                        $difference->compare(0) > 0 => ' ('.$value((string) $difference).' a mais)',
                        $difference->compare(0) < 0 => ' ('.$value((string) $difference->mul(-1)).' a menos)',
                        default => ' (em dia)',
                    };
                }
                break;
            case KpiMethod::Milestones:
                if ($result->hasData()) {
                    $notes[] = $result->measured.' de '.$result->expected.' etapas concluídas';
                    if ($result->pace !== null) {
                        $notes[] = 'Peso previsto até aqui: '.Format::number($result->pace);
                    }
                }
                break;
            case KpiMethod::Range:
                if ($result->min !== null && $result->max !== null) {
                    $notes[] = 'Faixa de '.Format::value($result->min, $kpi, false).' a '.$value($result->max);
                }
                break;
            case KpiMethod::RemainingPerMonth:
                if ($result->expected !== null) {
                    $notes[] = $result->expected === 1 ? 'Último mês do prazo' : $result->expected.' meses até o prazo, contando este';
                }
                break;
            default:
        }

        if (in_array($kpi->method, [KpiMethod::Baseline, KpiMethod::Range], true) && $result->expected > 0) {
            $notes[] = 'Cobertura: '.$result->measured.' de '.$result->expected.' dias encerrados com registro';
            if ($result->pending > 0) {
                $notes[] = $result->pending === 1 ? '1 dia sem registro' : $result->pending.' dias sem registro';
            }
        }

        if ($kpi->method === KpiMethod::FinancialBalance && $result->source !== null) {
            $notes[] = 'Saldo em '.Format::date(CarbonImmutable::parse($result->source['date'])).', em '.$result->source['currency'];
            $notes[] = 'Fonte: '.$result->source['name'].' ('.$result->source['scope'].')';
        }

        return $notes;
    }
}
