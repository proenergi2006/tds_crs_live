<?php

namespace App\Actions\Traits;

use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;

trait ResolvesPoCustomerBranchCode
{
    private function poCustomerBranchCode(PoCustomer $poCustomer): string
    {
        $branchCode = trim((string) $poCustomer->quotation?->branch?->inisial_cabang);

        if ($branchCode === '') {
            throw new BusinessRuleException('Cabang belum punya inisial.', 422);
        }

        return $branchCode;
    }
}
