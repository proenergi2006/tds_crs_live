<?php

namespace App\Support\Approvals;

use App\Enums\QuotationBrand;
use App\Enums\QuotationVerifierRole;
use App\Models\Quotation;
use App\Models\User;

class QuotationPendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'penawaran';
    }

    public function appliesTo(User $user): bool
    {
        return $this->verifierRoleIds($user) !== [];
    }

    public function pendingCountFor(User $user): int
    {
        $brands = array_map(fn (QuotationBrand $brand) => $brand->value, QuotationBrand::verifiableBy($user));

        return Quotation::waitingAtRoles($this->verifierRoleIds($user))
            ->whereIn('brand', $brands)
            ->count();
    }

    private function verifierRoleIds(User $user): array
    {
        $verifierRoleIds = array_map(fn (QuotationVerifierRole $role) => $role->value, QuotationVerifierRole::cases());

        return array_values(array_intersect($user->roles->pluck('id')->all(), $verifierRoleIds));
    }
}
