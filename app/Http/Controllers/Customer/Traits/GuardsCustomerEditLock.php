<?php

namespace App\Http\Controllers\Customer\Traits;

use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;

trait GuardsCustomerEditLock
{
    protected function blockIfCustomerEditLocked(Customer $customer): ?JsonResponse
    {
        if (!$customer->isEditLocked()) {
            return null;
        }

        return ApiResponse::error(
            $customer->editLockReason(),
            409
        );
    }
}
