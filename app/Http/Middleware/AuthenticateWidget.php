<?php

namespace App\Http\Middleware;

use App\Domains\Site\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateWidget
{
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-Chatboot-Api-Key') ?? $request->query('api_key');

        if (empty($apiKey)) {
            return response()->json(['message' => 'Clé API manquante.'], 401);
        }

        $site = Site::where('api_key', $apiKey)
            ->where('is_active', true)
            ->with('bot')
            ->first();

        if (!$site) {
            return response()->json(['message' => 'Clé API invalide ou site inactif.'], 401);
        }

        if (!$site->bot || !$site->bot->is_active) {
            return response()->json(['message' => 'Bot inactif.'], 403);
        }

        $request->attributes->set('current_site', $site);
        $request->attributes->set('current_bot', $site->bot);

        return $next($request);
    }
}
