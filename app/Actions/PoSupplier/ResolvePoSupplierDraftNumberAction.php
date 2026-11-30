<?php

namespace App\Actions\PoSupplier;

use App\Enums\DocumentType;
use App\Models\PoSupplier;
use App\Services\DocumentNumberGenerator;

class ResolvePoSupplierDraftNumberAction
{
    private const UNKNOWN_CODE = 'XXX';

    public function __construct(private readonly DocumentNumberGenerator $numberGenerator)
    {
    }

    public function execute(PoSupplier $poSupplier): string
    {
        $branchCode = trim((string) $poSupplier->creator?->cabang?->inisial_cabang);
        $supplierCode = trim((string) $poSupplier->supplier?->code);

        return $this->numberGenerator->preview(
            DocumentType::PoSupplier,
            $branchCode !== '' ? $branchCode : self::UNKNOWN_CODE,
            null,
            ['SUPPLIER_CODE' => $supplierCode !== '' ? $supplierCode : self::UNKNOWN_CODE]
        );
    }
}
