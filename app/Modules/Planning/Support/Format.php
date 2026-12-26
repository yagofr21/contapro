<?php

namespace App\Modules\Planning\Support;

use App\Modules\Planning\Enums\KpiUnit;
use App\Modules\Planning\Models\Kpi;
use Carbon\CarbonInterface;

/**
 * Formatação de exibição em pt-BR. Trabalha sobre a string decimal, sem passar por float.
 */
final class Format
{
    public static function number(string $value, int $minDecimals = 0, int $maxDecimals = 2): string
    {
        $rounded = (string) Decimal::of($value)->round($maxDecimals, \RoundingMode::HalfAwayFromZero);
        $negative = str_starts_with($rounded, '-') && trim($rounded, '-0.') !== '';
        [$integer, $decimals] = array_pad(explode('.', ltrim($rounded, '-')), 2, '');
        $decimals = str_pad(rtrim($decimals, '0'), $minDecimals, '0');
        $integer = strrev(implode('.', str_split(strrev($integer), 3)));

        return ($negative ? '−' : '').$integer.($decimals === '' ? '' : ','.$decimals);
    }

    public static function percent(string $value): string
    {
        return self::number($value, 0, 1).'%';
    }

    public static function value(string $value, Kpi $kpi, bool $withUnit = true): string
    {
        return match ($kpi->unit) {
            KpiUnit::Currency => self::money($value, $kpi->currency ?? 'BRL'),
            KpiUnit::Percent => self::number($value).'%',
            default => self::number($value).($withUnit ? ' '.$kpi->unit_label : ''),
        };
    }

    public static function money(string $value, string $currency): string
    {
        $number = self::number($value, 2);
        $symbol = $currency === 'BRL' ? 'R$' : $currency;

        return str_starts_with($number, '−')
            ? '−'.$symbol."\u{00A0}".mb_substr($number, 1)
            : $symbol."\u{00A0}".$number;
    }

    public static function date(CarbonInterface $date): string
    {
        return $date->format('d/m/Y');
    }

    public static function shortDate(CarbonInterface $date): string
    {
        return $date->format('d/m');
    }

    /** Valor decimal pronto para preencher um campo de digitação. */
    public static function input(?string $value): string
    {
        return $value === null ? '' : str_replace(['.', '−'], ['', '-'], self::number($value, 0, 4));
    }
}
