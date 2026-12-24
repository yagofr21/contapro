<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReadinessController;
use App\Http\Middleware\EnsureInvestmentOperationsEnabled;
use App\Modules\Dashboard\Http\Controllers\DashboardController;
use App\Modules\Dashboard\Http\Controllers\ReportController;
use App\Modules\Finance\Http\Controllers\AgendaController;
use App\Modules\Finance\Http\Controllers\BankController;
use App\Modules\Finance\Http\Controllers\BudgetController;
use App\Modules\Finance\Http\Controllers\CategoryController;
use App\Modules\Finance\Http\Controllers\ExpectedIncomeController;
use App\Modules\Finance\Http\Controllers\FinancialAccountController;
use App\Modules\Finance\Http\Controllers\FinancialGoalController;
use App\Modules\Finance\Http\Controllers\InstallmentController;
use App\Modules\Finance\Http\Controllers\RecurringScheduleController;
use App\Modules\Finance\Http\Controllers\SavingsPotController;
use App\Modules\Finance\Http\Controllers\TransactionController;
use App\Modules\Finance\Http\Controllers\TransactionTemplateController;
use App\Modules\Finance\Http\Controllers\TrendsController;
use App\Modules\ImportExport\Http\Controllers\CsvImportController;
use App\Modules\ImportExport\Http\Controllers\ImportTemplateController;
use App\Modules\ImportExport\Http\Controllers\InvestmentCsvExportController;
use App\Modules\ImportExport\Http\Controllers\ReconciliationController;
use App\Modules\ImportExport\Http\Controllers\TransactionCsvExportController;
use App\Modules\Investment\Http\Controllers\AssetController;
use App\Modules\Investment\Http\Controllers\AssetTransactionController;
use App\Modules\Investment\Http\Controllers\BrokerController;
use App\Modules\Investment\Http\Controllers\PortfolioController;
use App\Modules\MarketData\Http\Controllers\AssetQuoteController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/ready', ReadinessController::class)->name('ready');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/reports', ReportController::class)->name('reports.index');
    Route::get('/reports/transactions.csv', TransactionCsvExportController::class)
        ->name('reports.transactions.export');
    Route::get('/imports', [CsvImportController::class, 'index'])->name('imports.index');
    Route::get('/imports/template/{kind}', ImportTemplateController::class)->name('imports.template');
    Route::post('/imports', [CsvImportController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('imports.store');
    Route::get('/imports/{importBatch}', [CsvImportController::class, 'show'])->name('imports.show');
    Route::post('/imports/{importBatch}/confirm', [CsvImportController::class, 'confirm'])
        ->middleware('throttle:10,1')
        ->name('imports.confirm');
    Route::delete('/imports/{importBatch}', [CsvImportController::class, 'destroy'])->name('imports.destroy');
    Route::get('/reconciliations', [ReconciliationController::class, 'index'])->name('reconciliations.index');
    Route::get('/reconciliations/template', [ReconciliationController::class, 'template'])->name('reconciliations.template');
    Route::post('/reconciliations', [ReconciliationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('reconciliations.store');
    Route::get('/reconciliations/{reconciliation}', [ReconciliationController::class, 'show'])->name('reconciliations.show');
    Route::post('/reconciliations/{reconciliation}/confirm', [ReconciliationController::class, 'confirm'])
        ->middleware('throttle:10,1')
        ->name('reconciliations.confirm');
    Route::delete('/reconciliations/{reconciliation}', [ReconciliationController::class, 'destroy'])->name('reconciliations.destroy');
    Route::post('accounts/{account}/pay-card', [FinancialAccountController::class, 'payCard'])->name('accounts.pay-card');
    Route::resource('accounts', FinancialAccountController::class);
    Route::resource('banks', BankController::class)->except('show');
    Route::resource('categories', CategoryController::class);
    Route::resource('budgets', BudgetController::class)->except('show');
    Route::resource('goals', FinancialGoalController::class)->except('show');
    Route::resource('expected-incomes', ExpectedIncomeController::class)->only(['index', 'store', 'destroy']);
    Route::post('expected-incomes/{expectedIncome}/receive', [ExpectedIncomeController::class, 'receive'])
        ->name('expected-incomes.receive');
    Route::resource('transactions', TransactionController::class)->except('show');
    Route::post('transaction-templates', [TransactionTemplateController::class, 'store'])->name('transaction-templates.store');
    Route::put('transaction-templates/{template}', [TransactionTemplateController::class, 'update'])->name('transaction-templates.update');
    Route::delete('transaction-templates/{template}', [TransactionTemplateController::class, 'destroy'])->name('transaction-templates.destroy');
    Route::post('transaction-templates/{template}/launch', [TransactionTemplateController::class, 'launch'])->name('transaction-templates.launch');
    Route::get('caixinhas', [SavingsPotController::class, 'index'])->name('savings-pots.index');
    Route::post('caixinhas', [SavingsPotController::class, 'store'])->name('savings-pots.store');
    Route::post('caixinhas/saldos', [SavingsPotController::class, 'adjust'])->name('savings-pots.adjust');
    Route::put('caixinhas/{savingsPot}', [SavingsPotController::class, 'update'])->name('savings-pots.update');
    Route::delete('caixinhas/{savingsPot}', [SavingsPotController::class, 'destroy'])->name('savings-pots.destroy');
    Route::get('agenda', AgendaController::class)->name('agenda.index');
    Route::get('tendencias', TrendsController::class)->name('trends.index');
    Route::resource('recurring', RecurringScheduleController::class)->except('show');
    Route::resource('installments', InstallmentController::class)->except(['show', 'edit', 'update']);
    Route::middleware(EnsureInvestmentOperationsEnabled::class)->group(function () {
        Route::get('portfolios/{portfolio}/operations.csv', InvestmentCsvExportController::class)
            ->name('portfolios.operations.export');
        Route::resource('portfolios', PortfolioController::class);
        Route::resource('assets', AssetController::class)->only(['index', 'create', 'store']);
        Route::resource('brokers', BrokerController::class)->except(['show', 'destroy']);
        Route::post('assets/{asset}/refresh', AssetQuoteController::class)
            ->middleware('throttle:5,1')
            ->name('assets.refresh');
        Route::patch('assets/{asset}/auto-update', [AssetController::class, 'autoUpdate'])
            ->middleware('throttle:30,1')
            ->name('assets.auto-update');
        Route::get('portfolios/{portfolio}/operations/create', [AssetTransactionController::class, 'create'])
            ->name('investment-transactions.create');
        Route::post('portfolios/{portfolio}/operations', [AssetTransactionController::class, 'store'])
            ->name('investment-transactions.store');
        Route::resource('investment-transactions', AssetTransactionController::class)
            ->only(['edit', 'update', 'destroy']);
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
