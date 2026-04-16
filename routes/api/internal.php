<?php

use App\Http\Controllers\Internal\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes INTERNAL — Workers et traitements internes
|--------------------------------------------------------------------------
| Préfixe : /api/v1/internal
| Auth    : token interne (middleware auth.internal)
| Usage   : Jobs, workers, cron, outils de monitoring
*/

Route::get('/health', [HealthController::class, 'check']);
Route::get('/health/db', [HealthController::class, 'database']);
Route::get('/health/queue', [HealthController::class, 'queue']);
Route::get('/health/ai', [HealthController::class, 'aiService']);
