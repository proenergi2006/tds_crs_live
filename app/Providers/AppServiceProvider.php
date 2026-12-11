<?php

namespace App\Providers;

use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\GoodsReceiptItem;
use App\Models\Personnel;
use App\Models\ProofOfDelivery;
use App\Models\StockAllocation;
use App\Models\Transporter;
use App\Models\Truck;
use App\Models\User;
use App\Models\Vessel;
use App\Support\ImpersonationToken;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (app()->environment('uat')) {
            URL::forceScheme('https');
        }

        if ($this->app->environment('local', 'development') && config('mail.dev_redirect')) {
            Mail::alwaysTo(config('mail.dev_redirect'));
        }

        Relation::morphMap([
            'transporter' => Transporter::class,
            'personnel' => Personnel::class,
            'vessel' => Vessel::class,
            'truck' => Truck::class,
            'goods_receipt_item' => GoodsReceiptItem::class,
            'stock_allocation' => StockAllocation::class,
            'delivery_order' => DeliveryOrder::class,
            'delivery_plan' => DeliveryPlan::class,
            'proof_of_delivery' => ProofOfDelivery::class,
        ]);

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        Gate::before(function (User $user, string $ability) {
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
