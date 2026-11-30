<?php

namespace App\Actions\PoSupplier;

use App\Actions\Traits\ResolvesUserBranchCode;
use App\Enums\DocumentType;
use App\Enums\PoSupplierStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplier;
use App\Models\User;
use App\Services\Approval\DocumentApprovalService;
use App\Services\DocumentNumberGenerator;
use Illuminate\Support\Facades\DB;

class SubmitPoSupplierAction
{
    use ResolvesUserBranchCode;

    private const TEMPLATE_CODE = 'po_supplier';

    public function __construct(
        private readonly DocumentApprovalService $approvalService,
        private readonly DocumentNumberGenerator $numberGenerator
    ) {
    }

    public function execute(PoSupplier $poSupplier, User $user): PoSupplier
    {
        return DB::transaction(function () use ($poSupplier, $user) {
            $locked = PoSupplier::whereKey($poSupplier->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isEditable()) {
                throw new BusinessRuleException('Hanya PO Supplier berstatus draft atau ditolak yang dapat diajukan.');
            }

            $template = $this->approvalService->activeTemplate(self::TEMPLATE_CODE);

            if ($template === null || $template->steps->isEmpty()) {
                throw new BusinessRuleException('Template persetujuan PO Supplier belum aktif.', 422);
            }

            $number = $locked->number ?? $this->issueNumber($locked);

            $this->approvalService->startCycle(
                $locked,
                self::TEMPLATE_CODE
            );

            $locked->update([
                'number'     => $number,
                'status'     => PoSupplierStatus::InApproval,
                'updated_by' => $user->id,
            ]);

            return $locked->refresh();
        });
    }

    private function issueNumber(PoSupplier $poSupplier): string
    {
        $branchCode = $this->userBranchCode(
            $poSupplier->creator,
            'Pembuat PO Supplier belum terhubung ke cabang yang memiliki inisial.'
        );
        $supplierCode = trim((string) $poSupplier->supplier?->code);

        if ($supplierCode === '') {
            throw new BusinessRuleException('Supplier belum punya kode.', 422);
        }

        return $this->numberGenerator->next(
            DocumentType::PoSupplier,
            $branchCode,
            now(),
            ['SUPPLIER_CODE' => $supplierCode],
            (string) $poSupplier->supplier_id
        );
    }
}
