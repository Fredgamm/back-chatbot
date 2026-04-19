<?php

use App\Http\Controllers\AdminApi\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Chatbot IA Backend
|--------------------------------------------------------------------------
|
| Routes organisées en 4 groupes :
|   - public  : widget WordPress (pas d'auth user, auth par clé API bot)
|   - admin   : panneau d'administration
|   - webhooks: événements entrants externes
|   - internal: traitements internes / workers
|
*/

// ─────────────────────────────────────────────
// AUTH ADMIN — Pas de middleware auth:sanctum
// ─────────────────────────────────────────────
Route::prefix('v1/admin/auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// ─────────────────────────────────────────────
// PUBLIC API — Widget WordPress
// ─────────────────────────────────────────────
Route::prefix('v1/widget')
    ->middleware(['throttle:widget', 'auth.widget'])
    ->group(base_path('routes/api/public.php'));

// ─────────────────────────────────────────────
// ADMIN API — Panneau d'administration
// ─────────────────────────────────────────────
Route::prefix('v1/admin')
    ->middleware(['auth:sanctum', 'throttle:admin', 'admin'])
    ->group(base_path('routes/api/admin.php'));

// ─────────────────────────────────────────────
// WEBHOOKS — Événements externes
// ─────────────────────────────────────────────
Route::prefix('v1/webhooks')
    ->middleware(['verify.webhook.signature'])
    ->group(base_path('routes/api/webhooks.php'));

// ─────────────────────────────────────────────
// INTERNAL — Workers et traitements internes
// ─────────────────────────────────────────────
Route::prefix('v1/internal')
    ->middleware(['auth.internal'])
    ->group(base_path('routes/api/internal.php'));
