<?php

use App\Modules\Finance\Actions\AccrueSavingsYields;
use App\Modules\Finance\Actions\GenerateScheduledTransactions;
use App\Modules\Finance\Actions\ProcessInstallments;
use App\Modules\Investment\Enums\Market;
use App\Modules\Investment\Models\Asset;
use App\Modules\MarketData\Exceptions\MarketDataException;
use App\Modules\MarketData\Jobs\SyncQuote;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('market-data:sync', function (): int {
    if (! config('investment.operations_enabled')) {
        $this->error('Atualização de cotações desativada.');

        return 1;
    }
    Asset::query()
        ->where('is_active', true)
        ->whereIn('market', [Market::B3->value, Market::Crypto->value])
        ->where(fn ($query) => $query
            ->whereDoesntHave('assetPreferences', fn ($preferences) => $preferences->where('auto_update', false))
            ->orWhereHas('holdings.portfolio.user', fn ($owners) => $owners
                ->whereDoesntHave('assetPreferences', fn ($preferences) => $preferences
                    ->whereColumn('asset_preferences.asset_id', 'assets.id')
                    ->where('auto_update', false))))
        ->select('id')
        ->withExists('priceHistory')
        ->chunkById(100, function ($assets): void {
            foreach ($assets as $asset) {
                SyncQuote::dispatch($asset->id, ! $asset->price_history_exists);
            }
        });

    return 0;
})->purpose('Agenda a atualizacao de cotacoes dos ativos suportados');

Artisan::command('recurring:generate', function (): void {
    $created = app(GenerateScheduledTransactions::class)->handle();
    $this->info("Recorrencias geradas: {$created}");
})->purpose('Materializa transacoes de recorrencias vencidas');

Artisan::command('installments:process', function (): void {
    $created = app(ProcessInstallments::class)->handle();
    $this->info("Parcelas processadas: {$created}");
})->purpose('Materializa transacoes de parcelas vencidas');

Artisan::command('savings:accrue', function (): int {
    try {
        $created = app(AccrueSavingsYields::class)->handle();
    } catch (MarketDataException $exception) {
        report($exception);
        $this->error($exception->getMessage());

        return 1;
    }
    $this->info("Rendimentos lancados: {$created}");

    return 0;
})->purpose('Lanca o rendimento estimado das caixinhas pelo CDI');

if (config('investment.operations_enabled')) {
    Schedule::command('market-data:sync')
        ->cron('0 7,12,18 * * *')
        ->timezone('America/Sao_Paulo')
        ->onOneServer()
        ->withoutOverlapping();
}

Schedule::command('recurring:generate')
    ->dailyAt('02:30')
    ->timezone('America/Sao_Paulo')
    ->onOneServer()
    ->withoutOverlapping();

Schedule::command('installments:process')
    ->dailyAt('02:40')
    ->timezone('America/Sao_Paulo')
    ->onOneServer()
    ->withoutOverlapping();

Schedule::command('savings:accrue')
    ->cron('15 7,10,14,20 * * *')
    ->timezone('America/Sao_Paulo')
    ->onOneServer()
    ->withoutOverlapping();
