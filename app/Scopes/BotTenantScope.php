<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BotTenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = static::getTenantId();

        if ($tenantId === null) {
            return;
        }

        $builder->where('user_id', $tenantId);
    }

    public static function getTenantId(): ?int
    {
        $user = request()->user();

        if (! $user) {
            return null;
        }

        if (in_array($user->role, ['super_admin', 'admin'], true)) {
            return null;
        }

        return $user->id;
    }

    public static function withoutTenant(callable $callback): mixed
    {
        $builder = $callback();
        if ($builder instanceof Builder) {
            return $builder->withoutGlobalScope(self::class);
        }

        return $callback();
    }
}
