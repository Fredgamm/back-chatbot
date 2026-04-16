<?php

namespace App\Domains\Rule\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RuleCondition extends Model
{
    use HasFactory;

    protected $fillable = [
        'rule_id',
        'field',
        'operator',
        'value',
        'logical_op',
        'order',
    ];

    protected $casts = [
        'order' => 'integer',
    ];

    public function rule(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }

    /**
     * Évaluer la condition contre un contexte donné.
     */
    public function evaluate(array $context): bool
    {
        $actual = $context[$this->field] ?? null;

        return match ($this->operator) {
            'equals'      => $actual == $this->value,
            'not_equals'  => $actual != $this->value,
            'contains'    => str_contains((string) $actual, $this->value),
            'starts_with' => str_starts_with((string) $actual, $this->value),
            'ends_with'   => str_ends_with((string) $actual, $this->value),
            'in_list'     => in_array($actual, explode(',', $this->value)),
            'greater_than'=> (float) $actual > (float) $this->value,
            'less_than'   => (float) $actual < (float) $this->value,
            'is_set'      => !is_null($actual),
            'is_empty'    => is_null($actual) || $actual === '',
            default       => false,
        };
    }
}
