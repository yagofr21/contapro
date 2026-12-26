<?php

namespace App\Modules\Planning\Support;

use BcMath\Number;
use InvalidArgumentException;
use RoundingMode;

/**
 * Aritmética decimal exata. Valores trafegam como string e só são formatados na exibição.
 */
final class Decimal
{
    public const int SCALE = 4;

    public static function of(string|int $value): Number
    {
        return new Number($value);
    }

    /**
     * Interpreta a digitação em pt-BR ("3.000,50") ou decimal simples ("3000.50").
     */
    public static function parse(string $input): string
    {
        $value = trim(str_replace(['R$', ' ', "\u{00A0}"], '', $input));

        if (str_contains($value, ',')) {
            $value = str_replace(',', '.', str_replace('.', '', $value));
        } elseif (preg_match('/^-?[1-9]\d{0,2}(\.\d{3})+$/', $value) === 1) {
            $value = str_replace('.', '', $value);
        }

        if (preg_match('/^-?\d{1,15}(\.\d{1,4})?$/', $value) !== 1) {
            throw new InvalidArgumentException('Informe um número válido, com até 4 casas decimais.');
        }

        return self::normalize(self::of($value));
    }

    public static function normalize(Number $number): string
    {
        return (string) $number->round(self::SCALE, RoundingMode::HalfAwayFromZero)->add(0, self::SCALE);
    }

    /**
     * Percentual exato com duas casas, sem limitar a 0–100.
     */
    public static function percent(Number $part, Number $whole): string
    {
        return (string) $part->mul(100)->div($whole, 10)->round(2, RoundingMode::HalfAwayFromZero)->add(0, 2);
    }

    /** @param iterable<string|int> $values */
    public static function sum(iterable $values): Number
    {
        $total = self::of(0);

        foreach ($values as $value) {
            $total = $total->add($value);
        }

        return $total;
    }

    /** @param non-empty-list<string> $values */
    public static function average(array $values): Number
    {
        return self::sum($values)->div(count($values), 10);
    }
}
