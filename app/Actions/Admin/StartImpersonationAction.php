<?php

namespace App\Actions\Admin;

use App\Enums\ActivityEvent;
use App\Models\User;
use App\Services\Activity\ActivityRecorder;
use App\Support\ImpersonationToken;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class StartImpersonationAction
{
    public function __construct(private readonly ActivityRecorder $activity)
    {
    }

    public function execute(User $admin, PersonalAccessToken $adminToken, User $target): array
    {
        if (ImpersonationToken::decode($adminToken->name) !== null) {
            abort(409, 'Sedang impersonate user lain, kembali ke admin dulu');
        }

        if ($target->id === $admin->id) {
            abort(422, 'Tidak bisa impersonate diri sendiri');
        }

        if ($target->hasRole('Administrator')) {
            abort(403, 'Tidak bisa impersonate sesama admin');
        }

        if (! $target->is_active) {
            abort(403, 'User nonaktif tidak bisa di-impersonate');
        }

        $expiresAt = now()->addHours(2);

        $newToken = DB::transaction(function () use ($admin, $adminToken, $target, $expiresAt) {
            $newToken = $target->createToken(ImpersonationToken::encode($admin->id), ['*'], $expiresAt);

            $adminToken->delete();

            $this->activity->record(
                ActivityEvent::AuthImpersonationStarted,
                properties: ['target' => ['id' => $target->id, 'name' => $target->name]],
                actor: $admin
            );

            return $newToken;
        });

        return [
            'access_token' => $newToken->plainTextToken,
            'user'         => $target,
            'admin'        => ['id' => $admin->id, 'name' => $admin->name],
            'started_at'   => now()->toISOString(),
            'expires_at'   => $expiresAt->toISOString(),
        ];
    }
}
