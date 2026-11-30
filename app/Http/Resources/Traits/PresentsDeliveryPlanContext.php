<?php

namespace App\Http\Resources\Traits;

use App\Models\Customer;
use App\Models\PoCustomer;

trait PresentsDeliveryPlanContext
{
    private function poCustomerBlock(PoCustomer $poCustomer): array
    {
        return [
            'id'                 => $poCustomer->id,
            'customer_po_number' => $poCustomer->customer_po_number,
        ];
    }

    private function customerBlock(?Customer $customer): ?array
    {
        if ($customer === null) {
            return null;
        }

        return [
            'id'           => $customer->id_customer,
            'company_name' => $customer->company_name,
        ];
    }
}
