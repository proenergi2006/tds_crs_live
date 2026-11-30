<?php

namespace App\Support;

use Laravel\Sanctum\PersonalAccessToken;

class ImpersonationToken
{
    public const LEAVE_GRACE_HOURS = 8;

    public static function encode(int $adminId): string
    {
        return "impersonation:{$adminId}";
    }

    public static function decode(string $tokenName): ?int
    {
        if (! preg_match('/^impersonation:(\d+)$/', $tokenName, $matches)) {
            return null;
        }

        return (int) $matches[1];
    }

    public static function withinLeaveGrace(PersonalAccessToken $token): bool
    {
        if ($token->expires_at === null || ! $token->expires_at->isPast()) {
            return false;
        }

        return now()->lessThanOrEqualTo($token->expires_at->copy()->addHours(self::LEAVE_GRACE_HOURS));
    }
}
