<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReadinessController;
use App\Http\Middleware\EnsureInvestmentOperationsEnabled;
use App\Modules\Dashboard\Http\Controllers\DashboardController;
use App\Modules\Dashboard\Http\Controllers\ReportController;
use App\Modules\Dashboard\Http\Controllers\WidgetDeviceController;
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
use App\Modules\Planning\Http\Controllers\GoalController as PlanningGoalController;
use App\Modules\Planning\Http\Controllers\GoalItemController;
use App\Modules\Planning\Http\Controllers\GoalTypeController;
use App\Modules\Planning\Http\Controllers\InboxController;
use App\Modules\Planning\Http\Controllers\PreferenceController;
use App\Modules\Planning\Http\Controllers\RecordController;
use App\Modules\Planning\Http\Controllers\ReviewController;
use App\Modules\Planning\Http\Controllers\TodayController;
use App\Modules\Planning\Http\Controllers\TrackController;
use App\Modules\Reading\Http\Controllers\BookController;
use App\Modules\Reading\Http\Controllers\CoverController;
use App\Modules\Reading\Http\Controllers\FinishController;
use App\Modules\Reading\Http\Controllers\GoalController as ReadingGoalController;
use App\Modules\Reading\Http\Controllers\HistoryController;
use App\Modules\Reading\Http\Controllers\ImportController as ReadingImportController;
use App\Modules\Reading\Http\Controllers\ReviewController as ReadingReviewController;
use App\Modules\Reading\Http\Controllers\TodayController as ReadingTodayController;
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

    Route::get('/profile/widgets', [WidgetDeviceController::class, 'index'])->name('widgets.index');
    Route::post('/profile/widgets', [WidgetDeviceController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('widgets.store');
    Route::patch('/profile/widgets/{device}', [WidgetDeviceController::class, 'update'])->name('widgets.update');
    Route::delete('/profile/widgets/{device}', [WidgetDeviceController::class, 'destroy'])->name('widgets.destroy');
});

Route::middleware('auth')->prefix('metas-evolucao')->name('planning.')->group(function () {
    Route::get('/', TodayController::class)->name('today');

    Route::get('/trilhas', [TrackController::class, 'index'])->name('tracks.index');
    Route::post('/trilhas', [TrackController::class, 'store'])->name('tracks.store');
    Route::post('/trilhas/copiar', [TrackController::class, 'copy'])->name('tracks.copy');
    Route::get('/trilhas/{track}', [TrackController::class, 'show'])->whereNumber('track')->name('tracks.show');
    Route::patch('/trilhas/{track}', [TrackController::class, 'update'])->whereNumber('track')->name('tracks.update');
    Route::post('/trilhas/{track}/mover', [TrackController::class, 'move'])->whereNumber('track')->name('tracks.move');
    Route::post('/trilhas/{track}/arquivar', [TrackController::class, 'archive'])->whereNumber('track')->name('tracks.archive');
    Route::post('/trilhas/{track}/reativar', [TrackController::class, 'activate'])->whereNumber('track')->name('tracks.activate');

    Route::get('/metas/nova', [PlanningGoalController::class, 'create'])->name('goals.create');
    Route::post('/metas', [PlanningGoalController::class, 'store'])->name('goals.store');
    Route::get('/metas/{goal}', [PlanningGoalController::class, 'show'])->whereNumber('goal')->name('goals.show');
    Route::patch('/metas/{goal}', [PlanningGoalController::class, 'update'])->whereNumber('goal')->name('goals.update');
    Route::put('/metas/{goal}/agenda', [PlanningGoalController::class, 'schedule'])->whereNumber('goal')->name('goals.schedule');
    Route::put('/metas/{goal}/alvo', [PlanningGoalController::class, 'limits'])->whereNumber('goal')->name('goals.limits');
    Route::put('/metas/{goal}/pausa', [PlanningGoalController::class, 'pause'])->whereNumber('goal')->name('goals.pause');
    Route::put('/metas/{goal}/situacao', [PlanningGoalController::class, 'status'])->whereNumber('goal')->name('goals.status');
    Route::post('/metas/{goal}/prioridade', [PlanningGoalController::class, 'prioritize'])->whereNumber('goal')->name('goals.prioritize');

    Route::post('/metas/{goal}/conclusoes', [RecordController::class, 'complete'])->whereNumber('goal')->name('occurrences.store');
    Route::delete('/metas/{goal}/conclusoes/{date}', [RecordController::class, 'undo'])->whereNumber('goal')->name('occurrences.destroy');
    Route::post('/indicadores/{kpi}/registros', [RecordController::class, 'measure'])->whereNumber('kpi')->name('measurements.store');
    Route::patch('/registros/{measurement}', [RecordController::class, 'correct'])->whereNumber('measurement')->name('measurements.update');
    Route::delete('/registros/{measurement}', [RecordController::class, 'void'])->whereNumber('measurement')->name('measurements.destroy');
    Route::post('/registros/{measurement}/restaurar', [RecordController::class, 'restore'])->whereNumber('measurement')->name('measurements.restore');

    Route::post('/metas/{goal}/etapas', [GoalItemController::class, 'storeMilestone'])->whereNumber('goal')->name('milestones.store');
    Route::patch('/etapas/{milestone}', [GoalItemController::class, 'toggleMilestone'])->whereNumber('milestone')->name('milestones.update');
    Route::delete('/etapas/{milestone}', [GoalItemController::class, 'destroyMilestone'])->whereNumber('milestone')->name('milestones.destroy');
    Route::post('/metas/{goal}/passos', [GoalItemController::class, 'storeStep'])->whereNumber('goal')->name('steps.store');
    Route::patch('/passos/{step}', [GoalItemController::class, 'toggleStep'])->whereNumber('step')->name('steps.update');
    Route::delete('/passos/{step}', [GoalItemController::class, 'destroyStep'])->whereNumber('step')->name('steps.destroy');
    Route::patch('/indicadores/{kpi}', [GoalItemController::class, 'pin'])->whereNumber('kpi')->name('kpis.pin');

    Route::get('/revisao/{week?}', [ReviewController::class, 'show'])->name('review');
    Route::put('/revisao/{week}', [ReviewController::class, 'draft'])->name('review.draft');
    Route::post('/revisao/{week}/fechar', [ReviewController::class, 'close'])->name('review.close');

    Route::get('/ideias', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('/ideias', [InboxController::class, 'store'])->name('inbox.store');
    Route::patch('/ideias/{item}', [InboxController::class, 'update'])->whereNumber('item')->name('inbox.update');

    Route::get('/tipos', [GoalTypeController::class, 'index'])->name('types.index');
    Route::put('/tipos/{type}', [GoalTypeController::class, 'update'])->whereNumber('type')->name('types.update');
    Route::post('/tipos/{type}/duplicar', [GoalTypeController::class, 'duplicate'])->whereNumber('type')->name('types.duplicate');
    Route::patch('/tipos/{type}', [GoalTypeController::class, 'toggle'])->whereNumber('type')->name('types.toggle');

    Route::get('/preferencias', [PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::put('/preferencias', [PreferenceController::class, 'update'])->name('preferences.update');
});

Route::middleware('auth')->prefix('leitura')->name('reading.')->group(function () {
    Route::get('/', ReadingTodayController::class)->name('today');

    Route::get('/livros', [BookController::class, 'index'])->name('books.index');
    Route::post('/livros', [BookController::class, 'store'])->name('books.store');
    Route::get('/livros/{book}', [BookController::class, 'show'])->whereNumber('book')->name('books.show');
    Route::patch('/livros/{book}', [BookController::class, 'update'])->whereNumber('book')->name('books.update');
    Route::delete('/livros/{book}', [BookController::class, 'destroy'])->whereNumber('book')->name('books.destroy');
    Route::post('/livros/{book}/sessoes', [BookController::class, 'read'])->whereNumber('book')->name('sessions.store');
    Route::delete('/sessoes/{session}', [BookController::class, 'forget'])->whereNumber('session')->name('sessions.destroy');
    Route::get('/livros/{book}/capa', [CoverController::class, 'show'])->whereNumber('book')->name('covers.show');
    Route::post('/livros/{book}/capa', [CoverController::class, 'store'])->whereNumber('book')->name('covers.store');
    Route::post('/livros/{book}/conclusoes', [FinishController::class, 'store'])->whereNumber('book')->name('finishes.store');
    Route::delete('/conclusoes/{finish}', [FinishController::class, 'destroy'])->whereNumber('finish')->name('finishes.destroy');

    Route::get('/historico', HistoryController::class)->name('history');

    Route::get('/revisao', [ReadingReviewController::class, 'index'])->name('review');
    Route::post('/revisao/{highlight}', [ReadingReviewController::class, 'store'])->whereNumber('highlight')->name('review.store');

    Route::get('/metas', [ReadingGoalController::class, 'index'])->name('goals');
    Route::put('/metas', [ReadingGoalController::class, 'update'])->name('goals.update');

    Route::get('/importar', [ReadingImportController::class, 'index'])->name('imports');
    Route::delete('/importar/amazon', [ReadingImportController::class, 'discardAmazon'])->name('imports.amazon.discard');
    Route::delete('/importar/amazon/{batch}', [ReadingImportController::class, 'undoAmazon'])->whereUuid('batch')->name('imports.amazon.undo');
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/importar/marcacoes', [ReadingImportController::class, 'clippings'])->name('imports.clippings');
        Route::post('/importar/readflow', [ReadingImportController::class, 'readflow'])->name('imports.readflow');
        Route::post('/importar/amazon', [ReadingImportController::class, 'amazon'])->name('imports.amazon');
        Route::post('/importar/amazon/confirmar', [ReadingImportController::class, 'confirmAmazon'])->name('imports.amazon.confirm');
    });
});

require __DIR__.'/auth.php';
