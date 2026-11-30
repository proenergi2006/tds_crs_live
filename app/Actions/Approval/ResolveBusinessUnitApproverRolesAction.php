<?php

namespace App\Actions\Approval;

use App\Enums\QuotationBrand;
use App\Enums\QuotationVerifierRole;
use App\Models\Quotation;
use LogicException;

class ResolveBusinessUnitApproverRolesAction
{
    public function execute(string $flow, Quotation $quotation): array
    {
        $unit = $this->businessUnit($quotation);

        $approverKeys = config("approvals.{$flow}.{$unit}");

        if (! is_array($approverKeys) || $approverKeys === []) {
            throw new LogicException("Approvers for {$flow}.{$unit} are not configured.");
        }

        return array_map(
            fn (string $approverKey) => QuotationVerifierRole::fromApproverKey($approverKey)->value,
            array_values($approverKeys)
        );
    }

    private function businessUnit(Quotation $quotation): string
    {
        return match (true) {
            $quotation->brand === QuotationBrand::Proenergi => 'proenergi',
            $quotation->isPolimer()                         => 'tds_polimer',
            default                                         => 'tds_crushed_stone',
        };
    }
}
