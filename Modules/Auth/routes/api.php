<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Auth\Http\Controllers\BeneficiaryController;
use Modules\Auth\Http\Controllers\PersonLookupController;

Route::prefix('v1/auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('eid/start', [AuthController::class, 'electronicIdStart'])->middleware('throttle:10,1');
    Route::post('eid/poll', [AuthController::class, 'electronicIdPoll'])->middleware('throttle:120,1');

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Beneficiary login: a relative with read_access_after_death = 1 views a customer's account, read-only.
// To view the parent's data, call the normal customer APIs (GET) with the beneficiary token.
Route::prefix('v1/beneficiary')->group(function () {
    Route::post('login', [BeneficiaryController::class, 'login'])->middleware('throttle:10,1');
    Route::post('eid/start', [BeneficiaryController::class, 'electronicIdStart'])->middleware('throttle:10,1');
    Route::post('eid/poll', [BeneficiaryController::class, 'electronicIdPoll'])->middleware('throttle:120,1');
    Route::post('register', [BeneficiaryController::class, 'register'])->middleware('throttle:10,1');
    Route::post('select-parent', [BeneficiaryController::class, 'selectParent'])->middleware('throttle:20,1');

    Route::middleware('auth:api')->group(function () {
        Route::get('parent', [BeneficiaryController::class, 'parent']);
        Route::get('parents', [BeneficiaryController::class, 'parents']);
        Route::post('switch', [BeneficiaryController::class, 'switchAccount'])->middleware('throttle:20,1');
        Route::get('me', [BeneficiaryController::class, 'me']);
        Route::put('me', [BeneficiaryController::class, 'updateMe']);
        Route::post('me/avatar', [BeneficiaryController::class, 'uploadAvatar']);
        Route::post('logout', [BeneficiaryController::class, 'logout']);
    });
});

// Public: no token needed. Returns a person's full address, so it keeps a tight per-IP throttle.
Route::get('v1/person-lookup', [PersonLookupController::class, 'show'])->middleware('throttle:30,1');

Route::prefix('v1/profile')->middleware('auth:api')->group(function () {
    Route::get('/', [AuthController::class, 'show']);
    Route::put('/', [AuthController::class, 'update']);
    Route::post('avatar', [AuthController::class, 'uploadAvatar']);
});
