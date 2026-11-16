<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Enums\Currency;
use App\Modules\Finance\Queries\FinancialForecastQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrendsController
{
    public function __invoke(Request $request, FinancialForecastQuery $forecast): Response
    {
        $currency = Currency::tryFrom($request->string('currency')->toString()) ?? Currency::BRL;
        $history = $request->integer('forecast_history', 3);

        return Inertia::render('Trends/Index', [
            'forecast' => fn () => $forecast->forUser($request->user(), $currency->value, $history),
            'currencies' => array_column(Currency::cases(), 'value'),
        ]);
    }
}
