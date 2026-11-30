<?php

namespace App\Actions\PoCustomer;

use App\Enums\DocumentApprovalStatus;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PoCustomerClosureStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;
use App\Models\PoCustomerClosure;
use App\Models\User;
use App\Services\Approval\DocumentApprovalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DecidePoCustomerClosureAction
{
    private const NOT_PENDING_MESSAGE = 'Pengajuan penutupan ini tidak sedang menunggu persetujuan.';

    public function __construct(private readonly DocumentApprovalService $approvalService)
    {
    }

    public function execute(
        PoCustomerClosure $closure,
        DocumentApprovalStepStatus $status,
        User $user,
        ?string $note
    ): PoCustomerClosure {
        return DB::transaction(function () use ($closure, $status, $user, $note) {
            $lockedOrder = PoCustomer::whereKey($closure->po_customer_id)->lockForUpdate()->firstOrFail();
            $locked      = PoCustomerClosure::whereKey($closure->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw new BusinessRuleException(self::NOT_PENDING_MESSAGE, 409);
            }

            $cycle = $this->approvalService->activeCycle($locked);

            if ($cycle === null || $cycle->current_step_order === null) {
                throw new BusinessRuleException(self::NOT_PENDING_MESSAGE, 409);
            }

            if (! Gate::forUser($user)->allows('decideClosure', [$lockedOrder, $locked])) {
                throw new BusinessRuleException('Anda tidak berwenang memutuskan pengajuan penutupan pada langkah ini.', 403);
            }

            $result = $this->approvalService->decideStep(
                $locked,
                (int) $cycle->current_step_order,
                $status,
                $user->id,
                $note
            );

            if ($status === DocumentApprovalStepStatus::Rejected) {
                $locked->update(['status' => PoCustomerClosureStatus::Rejected, 'updated_by' => $user->id]);
            } elseif ($result?->status === DocumentApprovalStatus::Approved) {
                $this->applyClosedVolume($lockedOrder);
                $locked->update(['status' => PoCustomerClosureStatus::Approved, 'updated_by' => $user->id]);
            }

            return $locked->refresh();
        });
    }

    private function applyClosedVolume(PoCustomer $locked): void
    {
        $locked->items()
            ->withSum('deliveryPlanItems as planned_volume_sum', 'volume')
            ->get()
            ->each(fn ($item) => $item->update([
                'closed_volume' => round($item->closedVolume() + $item->remainingToPlanVolume(), 2),
            ]));
    }
}
