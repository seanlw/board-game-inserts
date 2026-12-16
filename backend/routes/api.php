<?php

use App\Http\Controllers\BggUserController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::middleware('throttle:api')->group(function () {
    Route::get('/stats', StatsController::class);
    Route::get('/catalog', CatalogController::class);
    Route::get('/games/{bggId}', [GameController::class, 'show'])->whereNumber('bggId');

    Route::get('/users/{username}', [BggUserController::class, 'show']);
    Route::get('/users/{username}/games', [BggUserController::class, 'games']);

    // Lookups and refreshes that start a BGG sync are limited in the controller.
    Route::post('/users/{username}/sync', [BggUserController::class, 'sync']);
});
