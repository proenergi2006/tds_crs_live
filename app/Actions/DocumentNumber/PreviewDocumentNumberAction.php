<?php

namespace App\Actions\DocumentNumber;

use App\Actions\Traits\ResolvesUserBranchCode;
use App\Enums\DocumentType;
use App\Enums\QuotationBrand;
use App\Exceptions\BusinessRuleException;
use App\Models\Cabang;
use App\Models\PoSupplier;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use Carbon\CarbonInterface;

class PreviewDocumentNumberAction
{
    use ResolvesUserBranchCode;

    public function __construct(private readonly DocumentNumberGenerator $generator)
    {
    }

    public function execute(
        DocumentType $type,
        array $validated,
        User $user,
        CarbonInterface $date
    ): array {
        $branchCode = match ($type) {
            DocumentType::PoSupplier => $this->poSupplierBranchCode($validated, $user),
            DocumentType::GoodsReceipt => $this->ownBranchCode($user),
            default => $this->selectedBranchCode((int) $validated['branch_id']),
        };

        return [
            'type' => $type->value,
            'pattern' => $this->generator->preview(
                $type,
                $branchCode,
                $type === DocumentType::PoSupplier ? null : $date,
                $this->tokens($type, $validated)
            ),
            'branch_code' => $branchCode,
        ];
    }

    private function ownBranchCode(User $user): string
    {
        return $this->userBranchCode($user, 'Akun Anda belum terhubung ke cabang yang memiliki inisial.');
    }

    private function poSupplierBranchCode(array $validated, User $user): string
    {
        if (! isset($validated['po_supplier_id'])) {
            return $this->ownBranchCode($user);
        }

        return $this->userBranchCode(
            PoSupplier::findOrFail($validated['po_supplier_id'])->creator,
            'Pembuat PO Supplier belum terhubung ke cabang yang memiliki inisial.'
        );
    }

    private function selectedBranchCode(int $branchId): string
    {
        $code = trim((string) Cabang::query()->findOrFail($branchId)->inisial_cabang);

        if ($code === '') {
            throw new BusinessRuleException('Cabang belum punya inisial.', 422);
        }

        return $code;
    }

    private function tokens(DocumentType $type, array $validated): array
    {
        return match ($type) {
            DocumentType::Quotation => ['BRAND' => QuotationBrand::from($validated['brand'])->documentNumberCode()],
            DocumentType::PoSupplier => ['SUPPLIER_CODE' => $this->supplierCode((int) $validated['supplier_id'])],
            default => [],
        };
    }

    private function supplierCode(int $supplierId): string
    {
        $code = trim((string) Supplier::query()->findOrFail($supplierId)->code);

        if ($code === '') {
            throw new BusinessRuleException('Supplier belum punya kode.', 422);
        }

        return $code;
    }
}
