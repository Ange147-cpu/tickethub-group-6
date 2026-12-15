<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

/*
| API v1 — préfixe /api/v1, noms de routes « v1. ».
*/
Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');

// BIL-301 : jetons d'API (Sanctum).
Route::post('auth/tokens', [TokenController::class, 'store'])
    ->middleware('throttle:login')
    ->name('auth.tokens.store');
Route::delete('auth/tokens/current', [TokenController::class, 'destroy'])
    ->middleware('auth:sanctum')
    ->name('auth.tokens.destroy');
