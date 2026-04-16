<?php

use App\Http\Controllers\Webhooks\WordPressWebhookController;
use App\Http\Controllers\Webhooks\CrmWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes WEBHOOKS — Événements externes entrants
|--------------------------------------------------------------------------
| Préfixe : /api/v1/webhooks
| Auth    : Vérification signature HMAC (middleware verify.webhook.signature)
*/

// WordPress : push de contenu depuis le plugin
Route::post('/wordpress/{siteUuid}/pages', [WordPressWebhookController::class, 'receivePage']);
Route::post('/wordpress/{siteUuid}/posts', [WordPressWebhookController::class, 'receivePost']);
Route::post('/wordpress/{siteUuid}/sync', [WordPressWebhookController::class, 'receiveSync']);
Route::delete('/wordpress/{siteUuid}/content/{contentId}', [WordPressWebhookController::class, 'deleteContent']);

// CRM
Route::post('/crm/lead-updated', [CrmWebhookController::class, 'leadUpdated']);
