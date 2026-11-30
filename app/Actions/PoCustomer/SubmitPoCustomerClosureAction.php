<?php

namespace App\Actions\PoCustomer;

use App\Actions\Approval\ResolveBusinessUnitApproverRolesAction;
use App\Enums\PoCustomerClosureStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;
use App\Models\PoCustomerClosure;
use App\Models\User;
use App\Services\Approval\DocumentApprovalService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use Throwable;

class SubmitPoCustomerClosureAction
{
    public function __construct(
        private readonly DocumentApprovalService $approvalService,
        private readonly ResolveBusinessUnitApproverRolesAction $approverRoles
    ) {
    }

    public function execute(PoCustomer $poCustomer, array $data, ?UploadedFile $revisedFile, User $user): PoCustomerClosure
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($poCustomer, $data, $revisedFile, $user, &$storedPath) {
                $locked = PoCustomer::whereKey($poCustomer->getKey())->lockForUpdate()->firstOrFail();

                $this->assertSubmittable($locked);

                $closure = PoCustomerClosure::create([
                    'po_customer_id'             => $locked->id,
                    'reason'                     => $data['reason'],
                    'revised_customer_po_number' => $data['revised_customer_po_number'] ?? null,
                    'status'                     => PoCustomerClosureStatus::Pending,
                    'created_by'                 => $user->id,
                ]);

                if ($revisedFile) {
                    $storedPath = $revisedFile->storeAs(
                        "po-customer-closures/{$closure->id}",
                        Str::random(20) . '.' . $revisedFile->getClientOriginalExtension(),
                        'public'
                    );

                    $closure->update(['revised_customer_po_file_path' => $storedPath]);
                }

                $this->approvalService->startCycleForRoles($closure, $this->approverRoleIds($locked));

                return $closure->refresh();
            });
        } catch (Throwable $e) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $e;
        }
    }

    private function approverRoleIds(PoCustomer $locked): array
    {
        try {
            return $this->approverRoles->execute('po_customer_closure', $locked->quotation);
        } catch (LogicException $e) {
            throw new BusinessRuleException('Approver penutupan untuk business unit ini belum dikonfigurasi.', 422, $e);
        }
    }

    private function assertSubmittable(PoCustomer $locked): void
    {
        $blocker = $locked->closureSubmissionBlocker();

        if ($blocker !== null) {
            throw new BusinessRuleException($blocker['message'], $blocker['status']);
        }
    }
}
