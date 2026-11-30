<?php

namespace App\Actions\Admin;

use App\Enums\ActivityEvent;
use App\Models\User;
use App\Services\Activity\ActivityRecorder;
use App\Support\ImpersonationToken;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class LeaveImpersonationAction
{
    public function __construct(private readonly ActivityRecorder $activity)
    {
    }

    public function execute(User $impersonatedUser, PersonalAccessToken $currentToken): array
    {
        $adminId = ImpersonationToken::decode($currentToken->name);

        if ($adminId === null) {
            abort(422, 'Token ini bukan sesi impersonasi');
        }

        $admin = User::find($adminId);

        if (! $admin || ! $admin->hasRole('Administrator') || ! $admin->is_active) {
            abort(403, 'Sesi admin sudah tidak valid, silakan login ulang');
        }

        $adminToken = DB::transaction(function () use ($admin, $currentToken, $impersonatedUser) {
            $adminToken = $admin->createToken('api_token');

            $currentToken->delete();

            $this->activity->record(
                ActivityEvent::AuthImpersonationEnded,
                properties: ['target' => ['id' => $impersonatedUser->id, 'name' => $impersonatedUser->name]],
                actor: $admin
            );

            return $adminToken;
        });

        return [
            'access_token' => $adminToken->plainTextToken,
            'admin'        => $admin,
        ];
    }
}
