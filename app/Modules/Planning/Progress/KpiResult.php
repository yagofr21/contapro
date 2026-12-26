<?php

namespace App\Modules\Planning\Progress;

/**
 * Resultado de um indicador. Valores são strings decimais; `reason` explica a ausência de dados.
 */
final readonly class KpiResult
{
    /** @param array{goal_id: int, name: string, scope: string, currency: string, date: string}|null $source origem financeira do valor */
    public function __construct(
        public ?string $value = null,
        public ?string $target = null,
        public ?string $ratio = null,
        public ?string $reason = null,
        public ?int $measured = null,
        public ?int $expected = null,
        public int $pending = 0,
        public ?string $pace = null,
        public ?string $min = null,
        public ?string $max = null,
        public ?array $source = null,
    ) {}

    public static function noData(string $reason, ?string $target = null, ?int $measured = null, ?int $expected = null, int $pending = 0): self
    {
        return new self(target: $target, reason: $reason, measured: $measured, expected: $expected, pending: $pending);
    }

    public function hasData(): bool
    {
        return $this->value !== null;
    }

    /** Preenchimento visual limitado a 0–100; o texto sempre mostra o valor real. */
    public function barWidth(): float
    {
        return max(0.0, min(100.0, (float) ($this->ratio ?? 0)));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(...$data);
    }
}
