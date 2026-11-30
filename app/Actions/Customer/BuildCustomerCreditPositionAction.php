<?php

namespace App\Actions\Customer;

use App\Models\Customer;
use App\Models\User;
use App\Policies\SalesConfirmationPolicy;

class BuildCustomerCreditPositionAction
{
    public function execute(Customer $customer, User $user): ?array
    {
        if (! $this->canView($user)) {
            return null;
        }

        $customer->loadMissing(['latestApprovedVerification', 'adminArnya.updatedBy:id,name']);

        $arnya = $customer->adminArnya;
        $limit = $customer->current_credit_limit;
        $arTotal = (float) ($arnya?->total_ar ?? 0);

        return [
            'limit'         => $limit === null ? null : (float) $limit,
            'ar_total'      => $arTotal,
            'ar_buckets'    => [
                'current' => (float) ($arnya?->outstanding_current ?? 0),
                'd1_30'   => (float) ($arnya?->overdue_1_30 ?? 0),
                'd31_60'  => (float) ($arnya?->overdue_31_60 ?? 0),
                'd61_90'  => (float) ($arnya?->overdue_61_90 ?? 0),
                'd90_plus' => (float) ($arnya?->overdue_90_plus ?? 0),
            ],
            'headroom'      => $limit === null ? null : (float) $limit - $arTotal,
            'is_over_limit' => $limit !== null && $arTotal > (float) $limit,
            'has_ar_data'   => $arnya !== null,
            'ar_updated_at' => $arnya?->updated_at?->toISOString(),
            'ar_updated_by' => $arnya?->updatedBy
                ? ['id' => $arnya->updatedBy->id, 'name' => $arnya->updatedBy->name]
                : null,
        ];
    }

    private function canView(User $user): bool
    {
        return $user->canAny(SalesConfirmationPolicy::ACCESS_PERMISSIONS) || $user->can('ar-aging.manage');
    }
}
