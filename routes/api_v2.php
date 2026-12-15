<?php

use App\Http\Controllers\Api\V2\EventController;
use Illuminate\Support\Facades\Route;

/*
| API v2 — préfixe /api/v2, noms de routes « v2. ».
| BIL-304 : seul le catalogue change (prix au format { amount, currency }).
*/
Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');
