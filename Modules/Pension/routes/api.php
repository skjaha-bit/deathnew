<?php

use Illuminate\Support\Facades\Route;
use Modules\Pension\Http\Controllers\PensionController;

Route::middleware('auth:api')->group(function () {
    Route::get('v1/pension-funds', [PensionController::class, 'fundOptions']);

    Route::prefix('v1/pension-entries')->group(function () {
        Route::get('/', [PensionController::class, 'index']);
        Route::post('/', [PensionController::class, 'store']);
        Route::post('update', [PensionController::class, 'update']);
        Route::post('delete', [PensionController::class, 'destroy']);
        Route::get('{pensionEntry}', [PensionController::class, 'show']);
    });

    Route::prefix('v1/pension-fund-inquiries')->group(function () {
        Route::get('/', [PensionController::class, 'inquiriesIndex']);
        Route::post('/', [PensionController::class, 'inquiriesStore']);
    });
});
