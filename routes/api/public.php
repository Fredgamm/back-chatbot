<?php

use App\Http\Controllers\PublicApi\ConversationController;
use App\Http\Controllers\PublicApi\MessageController;
use App\Http\Controllers\PublicApi\LeadController;
use App\Http\Controllers\PublicApi\BotController;
use App\Http\Controllers\PublicApi\SupportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes PUBLIC API — Widget WordPress
|--------------------------------------------------------------------------
| Préfixe : /api/v1/widget
| Auth    : clé API bot (middleware auth.widget)
| Usage   : Widget JavaScript embarqué dans WordPress
*/

// Informations du bot (message d'accueil, config widget)
Route::get('/bots/{botUuid}', [BotController::class, 'show']);

// Gestion des conversations
Route::post('/conversations', [ConversationController::class, 'start']);
Route::get('/conversations/{uuid}', [ConversationController::class, 'show']);
Route::post('/conversations/{uuid}/close', [ConversationController::class, 'close']);

// Gestion des messages
Route::post('/conversations/{uuid}/messages', [MessageController::class, 'send']);
Route::get('/conversations/{uuid}/messages', [MessageController::class, 'history']);

// Capture de lead
Route::post('/conversations/{uuid}/lead', [LeadController::class, 'capture']);

// Escalade humain — ticket de support
Route::post('/support', [SupportController::class, 'store']);
