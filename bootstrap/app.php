<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Pas de Sanctum stateful global — les routes widget sont des APIs publiques.
        // L'auth admin utilise les tokens Sanctum (Authorization: Bearer), pas les cookies.

        $middleware->alias([
            'auth.widget'              => \App\Http\Middleware\AuthenticateWidget::class,
            'auth.internal'            => \App\Http\Middleware\AuthenticateInternal::class,
            'verify.webhook.signature' => \App\Http\Middleware\VerifyWebhookSignature::class,
            'role'                     => \Spatie\Permission\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
