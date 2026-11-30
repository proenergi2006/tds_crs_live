<?php

namespace App\Support\Activity;

final class ActivityPropertyMasker
{
    public const MASK = '[MASKED]';

    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'face_descriptor',
        'remember_token',
        'api_token',
        'access_token',
        'plain_text_token',
        'otp',
        'authorization',
    ];

    public function mask(array $properties): array
    {
        $masked = [];

        foreach ($properties as $key => $value) {
            if ($this->isSensitiveKey((string) $key)) {
                $masked[$key] = self::MASK;

                continue;
            }

            $masked[$key] = is_array($value) ? $this->mask($value) : $value;
        }

        return $masked;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        return in_array($normalized, self::SENSITIVE_KEYS, true)
            || str_contains($normalized, 'password')
            || str_ends_with($normalized, 'token')
            || str_ends_with($normalized, 'secret')
            || str_ends_with($normalized, '_key');
    }
}
