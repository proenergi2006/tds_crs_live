<?php

namespace App\Actions\SalesConfirmation;

use App\Enums\DocumentApprovalStepStatus;
use App\Enums\SalesConfirmationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;
use App\Models\SalesConfirmation;
use App\Models\User;
use App\Services\Approval\DocumentApprovalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DecideSalesConfirmationAction
{
    public function __construct(private readonly DocumentApprovalService $approvalService)
    {
    }

    public function execute(
        SalesConfirmation $sc,
        DocumentApprovalStepStatus $status,
        int $actorId,
        ?string $note,
        string $pic
    ): SalesConfirmation {
        return DB::transaction(function () use ($sc, $status, $actorId, $note, $pic) {
            $locked   = SalesConfirmation::whereKey($sc->getKey())->lockForUpdate()->firstOrFail();
            $expected = $locked->expectedStepOrder();

            if ($expected === null) {
                throw new BusinessRuleException('Sales Confirmation ini tidak sedang menunggu keputusan.');
            }

            $cycle   = $this->approvalService->activeCycle($locked);
            $step    = $cycle?->steps->firstWhere('step_order', $expected);

            if ($cycle === null || (int) $cycle->current_step_order !== $expected || $step === null) {
                throw new BusinessRuleException('Step approval aktif tidak sesuai dengan status Sales Confirmation.');
            }

            $order = PoCustomer::findOrFail($locked->po_customer_id)->setRelation('salesConfirmation', $locked);

            if (! Gate::forUser(User::findOrFail($actorId))->allows('decideSalesConfirmation', $order)) {
                throw new BusinessRuleException('Anda tidak berwenang memutuskan Sales Confirmation pada langkah ini.', 403);
            }

            $isFinalStep = $expected === (int) $cycle->steps->max('step_order');

            $this->approvalService->decideStep($locked, $expected, $status, $actorId, $note);

            $locked->update([
                ...$this->outcome($status, $isFinalStep, $step->id_role),
                'lastupdate_by'   => $pic,
                'lastupdate_time' => now(),
            ]);

            return $locked->refresh();
        });
    }

    private function outcome(DocumentApprovalStepStatus $status, bool $isFinalStep, ?int $roleId): array
    {
        if ($status === DocumentApprovalStepStatus::Rejected) {
            return ['disposisi' => SalesConfirmationStatus::Rejected];
        }

        if (! $isFinalStep) {
            return ['disposisi' => SalesConfirmationStatus::InApproval];
        }

        return [
            'disposisi'     => SalesConfirmationStatus::Confirmed,
            'role_approved' => (string) $roleId,
            'tgl_approved'  => now(),
        ];
    }
}
