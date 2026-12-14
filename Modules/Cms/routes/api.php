<?php

use Illuminate\Support\Facades\Route;
use Modules\Cms\Http\Controllers\CmsController;

Route::prefix('v1')->group(function () {
    Route::get('cms-contents', [CmsController::class, 'contents']);
    Route::get('cms-contents/{id}', [CmsController::class, 'show'])->whereNumber('id');
    Route::get('banners', [CmsController::class, 'banners']);
});
