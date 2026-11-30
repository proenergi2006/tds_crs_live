<?php

namespace App\Actions\PoSupplier;

use App\Enums\DocumentApprovalStatus;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PoSupplierStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplier;
use App\Models\User;
use App\Services\Approval\DocumentApprovalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DecidePoSupplierAction
{
    private const NOT_PENDING_MESSAGE = 'PO Supplier ini tidak sedang menunggu persetujuan.';

    public function __construct(private readonly DocumentApprovalService $approvalService)
    {
    }

    public function execute(
        PoSupplier $poSupplier,
        DocumentApprovalStepStatus $status,
        User $user,
        ?string $note
    ): PoSupplier {
        if ($status === DocumentApprovalStepStatus::Rejected && trim((string) $note) === '') {
            throw new BusinessRuleException('Catatan wajib diisi saat menolak.', 422);
        }

        return DB::transaction(function () use ($poSupplier, $status, $user, $note) {
            $locked = PoSupplier::whereKey($poSupplier->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PoSupplierStatus::InApproval) {
                throw new BusinessRuleException(self::NOT_PENDING_MESSAGE, 409);
            }

            $cycle = $this->approvalService->activeCycle($locked);

            if ($cycle === null || $cycle->current_step_order === null) {
                throw new BusinessRuleException(self::NOT_PENDING_MESSAGE, 409);
            }

            if (! Gate::forUser($user)->allows('decide', $locked)) {
                throw new BusinessRuleException('Anda tidak berwenang memutuskan PO Supplier pada langkah ini.', 403);
            }

            $result = $this->approvalService->decideStep(
                $locked,
                (int) $cycle->current_step_order,
                $status,
                $user->id,
                $note
            );

            if ($status === DocumentApprovalStepStatus::Rejected) {
                $locked->update(['status' => PoSupplierStatus::Rejected, 'updated_by' => $user->id]);
            } elseif ($result?->status === DocumentApprovalStatus::Approved) {
                $locked->update(['status' => PoSupplierStatus::Approved, 'updated_by' => $user->id]);
            }

            return $locked->refresh();
        });
    }
}
