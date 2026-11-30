<?php

namespace App\Providers;

use App\Models\User;
use App\Support\ImpersonationToken;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
    ];

    public function boot(): void
    {
        Gate::before(function (\App\Models\User $user, string $ability) {
            if ($user->hasRole('Administrator')) {
                return true;
            }
        });

        Sanctum::authenticateAccessTokensUsing(function (PersonalAccessToken $accessToken, bool $isValid) {
            if ($isValid) {
                return (bool) $accessToken->tokenable?->is_active && $this->impersonatorIsActive($accessToken);
            }

            if (! $this->isImpersonationExpiredWithinGrace($accessToken)) {
                return $this->rejectAsSessionExpired($accessToken);
            }

            if (! $accessToken->tokenable?->is_active || ! $this->impersonatorIsActive($accessToken)) {
                return $this->rejectAsSessionExpired($accessToken);
            }

            if (request()->routeIs('impersonate.leave')) {
                return true;
            }

            request()->attributes->set('token_expired_reason', 'impersonation_expired');

            return false;
        });
    }

    private function rejectAsSessionExpired(PersonalAccessToken $accessToken): bool
    {
        request()->attributes->set('token_expired_reason', 'session_expired');
        $accessToken->delete();

        return false;
    }

    private function isImpersonationExpiredWithinGrace(PersonalAccessToken $accessToken): bool
    {
        if (ImpersonationToken::decode($accessToken->name) === null) {
            return false;
        }

        if (! ImpersonationToken::withinLeaveGrace($accessToken)) {
            return false;
        }

        $lifetimeMinutes = config('sanctum.expiration');

        return ! $lifetimeMinutes || $accessToken->created_at->gt(now()->subMinutes($lifetimeMinutes));
    }

    private function impersonatorIsActive(PersonalAccessToken $accessToken): bool
    {
        $adminId = ImpersonationToken::decode($accessToken->name);

        return $adminId === null || User::whereKey($adminId)->where('is_active', true)->exists();
    }
}
