<?php

namespace Modules\ApiManagement\App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use Modules\Auth\App\Models\User;

class ApiManagementServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Sanctum::authenticateAccessTokensUsing(function ($accessToken, bool $isValid): bool {
            if (!str_starts_with((string) $accessToken->name, 'api-management:')) {
                return $isValid;
            }

            return $accessToken->tokenable instanceof User
                && (!$accessToken->expires_at || !$accessToken->expires_at->isPast());
        });

        $this->loadRoutesFrom(__DIR__ . '/../../routes/api.php');
    }
}
