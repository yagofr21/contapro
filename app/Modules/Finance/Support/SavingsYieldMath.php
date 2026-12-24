<?php

namespace App\Modules\Finance\Support;

class SavingsYieldMath
{
    /**
     * Estimates one business day of yield, rounded to cents.
     *
     * @param  numeric-string  $balance
     * @param  numeric-string  $dailyRate  Daily CDI, in percent (e.g. 0.050788).
     * @param  numeric-string  $cdiPercentage  Contracted share of the CDI (e.g. 115).
     * @param  numeric-string  $taxRate  Income tax withheld from the yield, in percent.
     * @return numeric-string
     */
    public static function daily(string $balance, string $dailyRate, string $cdiPercentage, string $taxRate = '0'): string
    {
        if (bccomp($balance, '0', 4) <= 0) {
            return '0.00';
        }

        $gross = bcmul(bcmul($balance, bcdiv($dailyRate, '100', 12), 16), bcdiv($cdiPercentage, '100', 8), 16);

        return bcround(bcmul($gross, bcdiv(bcsub('100', $taxRate, 4), '100', 8), 16), 2);
    }
}
