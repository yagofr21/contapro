<?php

use App\Modules\Dashboard\Http\Controllers\WidgetApiController;
use App\Modules\Dashboard\Http\Middleware\AuthenticateWidgetDevice;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/widget')->name('api.widget.')->group(function () {
    Route::post('/pair', [WidgetApiController::class, 'pair'])
        ->middleware('throttle:10,1,widget-pair')
        ->name('pair');
    Route::get('/summary', [WidgetApiController::class, 'summary'])
        ->middleware(['throttle:60,1,widget-summary', AuthenticateWidgetDevice::class])
        ->name('summary');
});
