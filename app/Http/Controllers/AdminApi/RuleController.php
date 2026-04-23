<?php

namespace App\Http\Controllers\AdminApi;

use App\Domains\Bot\Models\Bot;
use App\Domains\Rule\Models\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RuleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Rule::query()
            ->with(['ruleConditions', 'ruleActions'])
            ->whereHas('bot', fn($q) => $q->where('user_id', auth()->id()));

        if ($request->filled('bot_id')) {
            $botId = $this->resolveBotId((string) $request->input('bot_id'));
            if ($botId) {
                $query->where('bot_id', $botId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $rules = $query
            ->orderBy('priority', 'desc')
            ->get();

        return response()->json(['data' => $rules]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bot_id'      => 'required|string',
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:instruction,forbidden,required,conditional',
            'instruction' => 'required|string',
            'priority'    => 'nullable|integer|min:0|max:100',
            'conditions'  => 'nullable|array',
        ]);

        $botId = $this->resolveBotId((string) $data['bot_id']);
        if (!$botId) {
            abort(404, 'Bot introuvable.');
        }

        $bot = Bot::where('id', $botId)->where('user_id', auth()->id())->first();
        if (!$bot) {
            abort(403, 'Accès non autorisé.');
        }

        $rule = Rule::create([
            'bot_id'      => $botId,
            'name'        => $data['name'],
            'type'        => $data['type'],
            'instruction' => $data['instruction'],
            'priority'    => $data['priority'] ?? 0,
            'conditions'  => $data['conditions'] ?? null,
            'is_active'   => true,
        ]);

        $this->syncRuleConditionsAndActions($rule, $request);

        return response()->json(['data' => $rule->load(['ruleConditions', 'ruleActions'])], 201);
    }

    public function show(Rule $rule): JsonResponse
    {
        $this->authorizeRule($rule);

        return response()->json(['data' => $rule->load(['ruleConditions', 'ruleActions'])]);
    }

    public function update(Request $request, Rule $rule): JsonResponse
    {
        $this->authorizeRule($rule);

        $data = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'instruction' => 'sometimes|string',
            'priority'    => 'nullable|integer|min:0|max:100',
            'conditions'  => 'nullable|array',
            'is_active'   => 'nullable|boolean',
        ]);

        $rule->update(array_filter($data, fn($v) => !is_null($v)));
        $this->syncRuleConditionsAndActions($rule, $request);

        return response()->json(['data' => $rule->fresh()->load(['ruleConditions', 'ruleActions'])]);
    }

    public function destroy(Rule $rule): JsonResponse
    {
        $this->authorizeRule($rule);

        $rule->delete();

        return response()->json(['message' => 'Règle supprimée.']);
    }

    public function toggle(Rule $rule): JsonResponse
    {
        $this->authorizeRule($rule);

        $rule->update(['is_active' => !$rule->is_active]);

        return response()->json(['data' => $rule->fresh()->load(['ruleConditions', 'ruleActions'])]);
    }

    private function syncRuleConditionsAndActions(Rule $rule, Request $request): void
    {
        // Optional advanced payload:
        // - rule_conditions: [{field,operator,value,logical_op,order}]
        // - rule_actions: [{type,config,order}]
        if ($request->has('rule_conditions')) {
            $validated = $request->validate([
                'rule_conditions'             => 'nullable|array',
                'rule_conditions.*.field'     => 'required|string|max:100',
                'rule_conditions.*.operator'  => 'required|in:equals,not_equals,contains,starts_with,ends_with,in_list,greater_than,less_than,is_set,is_empty',
                'rule_conditions.*.value'     => 'nullable|string',
                'rule_conditions.*.logical_op'=> 'nullable|in:AND,OR',
                'rule_conditions.*.order'     => 'nullable|integer|min:0',
            ]);

            $rule->ruleConditions()->delete();
            foreach (($validated['rule_conditions'] ?? []) as $i => $condition) {
                $rule->ruleConditions()->create([
                    'field'      => $condition['field'],
                    'operator'   => $condition['operator'],
                    'value'      => $condition['value'] ?? '',
                    'logical_op' => $condition['logical_op'] ?? 'AND',
                    'order'      => $condition['order'] ?? $i,
                ]);
            }
        }

        if ($request->has('rule_actions')) {
            $validated = $request->validate([
                'rule_actions'           => 'nullable|array',
                'rule_actions.*.type'    => 'required|string|max:100',
                'rule_actions.*.config'  => 'nullable|array',
                'rule_actions.*.order'   => 'nullable|integer|min:0',
            ]);

            $rule->ruleActions()->delete();
            foreach (($validated['rule_actions'] ?? []) as $i => $action) {
                $rule->ruleActions()->create([
                    'type'   => $action['type'],
                    'config' => $action['config'] ?? null,
                    'order'  => $action['order'] ?? $i,
                ]);
            }
        }
    }

    private function authorizeRule(Rule $rule): void
    {
        $bot = $rule->bot;
        if ($bot && $bot->user_id !== null && $bot->user_id !== auth()->id()) {
            abort(403, 'Accès non autorisé.');
        }
    }

    private function resolveBotId(string $rawBotId): ?int
    {
        $rawBotId = trim($rawBotId);
        if ($rawBotId === '') {
            return null;
        }

        if (ctype_digit($rawBotId)) {
            return (int) $rawBotId;
        }

        return Bot::query()->where('uuid', $rawBotId)->value('id');
    }
}
