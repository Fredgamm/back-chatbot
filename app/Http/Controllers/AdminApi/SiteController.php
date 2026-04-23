<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Site\Models\Site;
use App\Http\Controllers\Controller;
use App\Jobs\ScanSiteJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    public function index(): JsonResponse
    {
        $sites = Site::whereHas('bot', fn($q) => $q->where('user_id', auth()->id()))
            ->withCount(['knowledgeSources', 'conversations'])
            ->get();

        return response()->json(['data' => $sites]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bot_id'  => 'required|exists:bots,id',
            'url'     => 'required|url|max:255',
            'name'    => 'nullable|string|max:255',
            'api_key' => 'nullable|string',
        ]);

        $bot = Bot::where('id', $data['bot_id'])
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $site = Site::create([
            'bot_id'    => $bot->id,
            'url'       => $data['url'],
            'name'      => $data['name'] ?? $data['url'],
            'api_key'   => $data['api_key'] ?? Str::random(40),
            'is_active' => true,
        ]);

        return response()->json(['data' => $site], 201);
    }

    public function show(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        return response()->json([
            'data' => $site->load(['bot', 'knowledgeSources']),
        ]);
    }

    public function update(Request $request, Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        $data = $request->validate([
            'url'       => 'sometimes|url|max:255',
            'name'      => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $site->update(array_filter($data, fn($v) => !is_null($v)));

        return response()->json(['data' => $site->fresh()]);
    }

    public function destroy(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        $site->delete();

        return response()->json(['message' => 'Site supprimé.']);
    }

    public function triggerScan(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        ScanSiteJob::dispatch($site->id)->onQueue('default');

        return response()->json(['message' => 'Scan déclenché.', 'site_id' => $site->id]);
    }

    public function syncStatus(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        $sources = $site->knowledgeSources()->with(['documents' => function ($q) {
            $q->select('id', 'knowledge_source_id', 'status');
        }])->get();

        return response()->json([
            'data' => [
                'sources_total'   => $sources->count(),
                'documents_total' => $sources->sum(fn($s) => $s->documents->count()),
                'pending'         => $sources->sum(fn($s) => $s->documents->where('status', 'pending')->count()),
                'embedded'        => $sources->sum(fn($s) => $s->documents->where('status', 'embedded')->count()),
                'failed'          => $sources->sum(fn($s) => $s->documents->where('status', 'failed')->count()),
            ],
        ]);
    }

    public function triggerSync(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        ScanSiteJob::dispatch($site->id)->onQueue('default');

        return response()->json(['message' => 'Synchronisation déclenchée.']);
    }

    private function authorizeSite(Site $site): void
    {
        $bot = $site->bot;
        if ($bot && $bot->user_id !== null && $bot->user_id !== auth()->id()) {
            abort(403, 'Accès non autorisé.');
        }
    }
}
