<?php

namespace App\Actions\Customer;

use App\Models\Customer;
use App\Models\User;
use App\Policies\SalesConfirmationPolicy;
use App\Queries\CustomerReceivableQuery;

class BuildCustomerCreditPositionAction
{
    public function __construct(private readonly CustomerReceivableQuery $receivables)
    {
    }

    public function execute(Customer $customer, User $user): ?array
    {
        if (! $this->canView($user)) {
            return null;
        }

        $customer->loadMissing(['latestApprovedVerification', 'adminArnya.updatedBy:id,name']);

        $arnya = $customer->adminArnya;
        $limit = $customer->current_credit_limit;
        $receivable = $this->receivables->forCustomer($customer->id_customer);
        $combined = $this->receivables->combine($arnya, $receivable['invoice_buckets']);
        $arTotal = $combined['total']['total'];

        return [
            'limit'         => $limit === null ? null : (float) $limit,
            'ar_total'      => $arTotal,
            'ar_buckets'    => [
                'current'  => $combined['total']['current'],
                'd1_30'    => $combined['total']['d1_30'],
                'd31_60'   => $combined['total']['d31_60'],
                'd61_90'   => $combined['total']['d61_90'],
                'd90_plus' => $combined['total']['d90_plus'],
            ],
            'headroom'      => $limit === null ? null : round((float) $limit - $arTotal, 2),
            'is_over_limit' => $limit !== null && $arTotal > (float) $limit,
            'has_ar_data'   => $arnya !== null || $receivable['invoice_buckets']['open_invoice_count'] > 0,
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
