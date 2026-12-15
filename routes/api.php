<?php

use Illuminate\Support\Facades\Route;

/*
| Toutes les routes de l'API sont versionnées.
| v1 : routes/api_v1.php — v2 : routes/api_v2.php (BIL-304).
| BIL-303 : chaque version passe par le limiteur « api ».
*/
Route::prefix('v1')
    ->name('v1.')
    ->middleware('throttle:api')
    ->group(base_path('routes/api_v1.php'));

Route::prefix('v2')
    ->name('v2.')
    ->middleware('throttle:api')
    ->group(base_path('routes/api_v2.php'));
