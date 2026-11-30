<?php

namespace App\Actions\Traits;

use App\Exceptions\BusinessRuleException;
use App\Models\User;

trait ResolvesUserBranchCode
{
    private function userBranchCode(?User $user, string $missingMessage): string
    {
        $branchCode = trim((string) $user?->cabang?->inisial_cabang);

        if ($branchCode === '') {
            throw new BusinessRuleException($missingMessage, 422);
        }

        return $branchCode;
    }
}
