<?php

use App\Http\Controllers\AdminApi\BotController;
use App\Http\Controllers\AdminApi\SiteController;
use App\Http\Controllers\AdminApi\KnowledgeController;
use App\Http\Controllers\AdminApi\ConversationController;
use App\Http\Controllers\AdminApi\LeadController;
use App\Http\Controllers\AdminApi\RuleController;
use App\Http\Controllers\AdminApi\IntentController;
use App\Http\Controllers\AdminApi\AnalyticsController;
use App\Http\Controllers\AdminApi\IntegrationController;
use App\Http\Controllers\AdminApi\UserController;
use App\Http\Controllers\AdminApi\SupportTicketController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes ADMIN API — Panneau d'administration
|--------------------------------------------------------------------------
| Préfixe : /api/v1/admin
| Auth    : Sanctum (token admin)
*/

// Bots
Route::apiResource('bots', BotController::class);
Route::post('bots/{bot}/activate', [BotController::class, 'activate']);
Route::post('bots/{bot}/deactivate', [BotController::class, 'deactivate']);
Route::get('bots/{bot}/stats', [BotController::class, 'stats']);

// Sites WordPress
Route::apiResource('sites', SiteController::class);
Route::post('sites/{site}/scan', [SiteController::class, 'triggerScan']);
Route::get('sites/{site}/sync-status', [SiteController::class, 'syncStatus']);
Route::post('sites/{site}/sync', [SiteController::class, 'triggerSync']);

// Base de connaissance — Sources
Route::prefix('knowledge')->group(function () {
    Route::get('sources', [KnowledgeController::class, 'index']);
    Route::post('sources', [KnowledgeController::class, 'store']);
    Route::get('sources/{source}', [KnowledgeController::class, 'show']);
    Route::put('sources/{source}', [KnowledgeController::class, 'update']);
    Route::patch('sources/{source}', [KnowledgeController::class, 'update']);
    Route::delete('sources/{source}', [KnowledgeController::class, 'destroy']);

    // Documents
    Route::post('documents', [KnowledgeController::class, 'storeDocument']);
    Route::get('documents/{document}', [KnowledgeController::class, 'showDocument']);
    Route::delete('documents/{document}', [KnowledgeController::class, 'destroyDocument']);
    Route::post('documents/{document}/chunk', [KnowledgeController::class, 'triggerChunking']);
    Route::post('documents/{document}/embed', [KnowledgeController::class, 'triggerEmbedding']);
});

// Règles métier
Route::apiResource('rules', RuleController::class);
Route::post('rules/{rule}/toggle', [RuleController::class, 'toggle']);

// Intentions
Route::apiResource('intents', IntentController::class);

// Conversations
Route::get('conversations', [ConversationController::class, 'index']);
Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
Route::get('conversations/{conversation}/messages', [ConversationController::class, 'messages']);
Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy']);

// Leads
Route::apiResource('leads', LeadController::class);
Route::post('leads/{lead}/export', [LeadController::class, 'export']);
Route::patch('leads/{lead}/status', [LeadController::class, 'updateStatus']);

// Analytics
Route::prefix('analytics')->group(function () {
    Route::get('overview', [AnalyticsController::class, 'overview']);
    Route::get('conversations', [AnalyticsController::class, 'conversations']);
    Route::get('messages', [AnalyticsController::class, 'messages']);
    Route::get('leads', [AnalyticsController::class, 'leads']);
    Route::get('ai-usage', [AnalyticsController::class, 'aiUsage']);
    Route::get('retrieval', [AnalyticsController::class, 'retrieval']);
    Route::get('intents', [AnalyticsController::class, 'intents']);
});

// Intégrations
Route::apiResource('integrations', IntegrationController::class);
Route::post('integrations/{integration}/test', [IntegrationController::class, 'test']);

// Tickets de support
Route::get('support/stats', [SupportTicketController::class, 'stats']);
Route::apiResource('support', SupportTicketController::class)->except(['store', 'create', 'edit']);

// Utilisateurs admin
Route::apiResource('users', UserController::class);
