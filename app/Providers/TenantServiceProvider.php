<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class TenantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('tenant.context', function () {
            return new class
            {
                private ?int $tenantId = null;

                private bool $enabled = true;

                public function setTenantId(?int $id): void
                {
                    $this->tenantId = $id;
                }

                public function getTenantId(): ?int
                {
                    return $this->tenantId;
                }

                public function enable(): void
                {
                    $this->enabled = true;
                }

                public function disable(): void
                {
                    $this->enabled = false;
                }

                public function isEnabled(): bool
                {
                    return $this->enabled;
                }

                public function setFromRequest(): void
                {
                    $user = request()->user();

                    if (! $user) {
                        $this->tenantId = null;

                        return;
                    }

                    if (in_array($user->role, ['super_admin', 'admin'], true)) {
                        $this->tenantId = null;

                        return;
                    }

                    $this->tenantId = $user->id;
                }
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
