<?php

use App\Http\Controllers\PublicApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:public-api')->group(function () {
    Route::get('/cities', [PublicApiController::class, 'cities']);
    Route::get('/times', [PublicApiController::class, 'times']);
});
