<?php

namespace App\Actions\PoSupplier;

use App\Enums\DocumentApprovalStatus;
use App\Enums\PoSupplierStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplier;
use App\Models\Role;
use App\Models\User;
use App\Services\Approval\DocumentApprovalService;
use Illuminate\Support\Facades\DB;

class ReopenPoSupplierAction
{
    private const MANAGE_PERMISSION = 'po-supplier.manage';

    public function __construct(private readonly DocumentApprovalService $approvalService)
    {
    }

    public function execute(PoSupplier $poSupplier, string $reason, User $actor): PoSupplier
    {
        return DB::transaction(function () use ($poSupplier, $reason, $actor) {
            $locked = PoSupplier::whereKey($poSupplier->getKey())->lockForUpdate()->firstOrFail();

            $blocker = $locked->reopenBlocker();

            if ($blocker !== null) {
                throw new BusinessRuleException($blocker);
            }

            $this->cancelApproval($locked, $actor, $reason);

            $locked->update([
                'status'     => PoSupplierStatus::Draft,
                'updated_by' => $actor->id,
            ]);

            return $locked->refresh();
        });
    }

    private function cancelApproval(PoSupplier $poSupplier, User $actor, string $reason): void
    {
        $manageRole = $actor->roles->first(fn (Role $role) => $role->hasPermissionTo(self::MANAGE_PERMISSION));
        $roleId = ($manageRole ?? $actor->roles->first())?->id;
        $cycle = $poSupplier->latestDocumentApproval;

        if ($cycle && in_array($cycle->status, [DocumentApprovalStatus::InProgress, DocumentApprovalStatus::Approved], true)) {
            $this->approvalService->cancelCycle($cycle, $actor->id, $roleId, $reason);

            return;
        }

        $this->approvalService->startCancelledCycle($poSupplier, $actor->id, $roleId, $reason);
    }
}
