<?php

namespace App\Actions\SalesConfirmation;

use App\Actions\Approval\ResolveBusinessUnitApproverRolesAction;
use App\Enums\PoCustomerScProcessState;
use App\Enums\SalesConfirmationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomerAdminArnya;
use App\Models\PoCustomer;
use App\Models\SalesConfirmation;
use App\Models\SalesConfirmationApproval;
use App\Services\Approval\DocumentApprovalService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SaveSalesConfirmationAction
{
    public function __construct(
        private readonly DocumentApprovalService $approvalService,
        private readonly ResolveBusinessUnitApproverRolesAction $approverRoles
    ) {}

    public function execute(
        PoCustomer $poCustomer,
        array $data,
        string $pic,
        array $newFiles = [],
        array $removedPaths = []
    ): SalesConfirmation {
        $idCustomer = $poCustomer->customer_id;
        $removedFromList = [];
        $storedNew = [];

        try {
            $sc = DB::transaction(function () use (
                $poCustomer,
                $data,
                $pic,
                $idCustomer,
                $newFiles,
                $removedPaths,
                &$removedFromList,
                &$storedNew
            ) {
                $this->assertSubmittable($poCustomer);

                $arnya = CustomerAdminArnya::where('id_customer', $idCustomer)->first();
                $limit = (float) ($poCustomer->customer?->current_credit_limit ?? 0);

                $adminSummary = trim((string) ($data['admin_summary'] ?? ''));

                $sc = SalesConfirmation::updateOrCreate(
                    ['po_customer_id' => $poCustomer->id],
                    [
                        'id_customer'     => $idCustomer,
                        'credit_limit'    => $limit,
                        'not_yet'         => (float) ($arnya->outstanding_current ?? 0),
                        'ov_up_07'        => 0,
                        'ov_under_30'     => (float) ($arnya->overdue_1_30 ?? 0),
                        'ov_under_60'     => (float) ($arnya->overdue_31_60 ?? 0),
                        'ov_under_90'     => (float) ($arnya->overdue_61_90 ?? 0),
                        'ov_up_90'        => (float) ($arnya->overdue_90_plus ?? 0),
                        'disposisi'       => SalesConfirmationStatus::InApproval,
                        'flag_approval'   => 1,
                        'role_approved'   => null,
                        'tgl_approved'    => null,
                        'lastupdate_by'   => $pic,
                        'lastupdate_time' => now(),
                    ]
                );

                if ($sc->wasRecentlyCreated) {
                    $sc->created_time = now();
                    $sc->created_by   = $pic;
                    $sc->save();
                }

                $existingList = SalesConfirmationApproval::where('id_sales', $sc->id)->value('adm_attachments') ?? [];
                [$keptList, $removedFromList] = $this->splitRemoved($existingList, $removedPaths);
                $storedNew = $this->storeFiles($sc, $newFiles);

                SalesConfirmationApproval::updateOrCreate(
                    ['id_sales' => $sc->id],
                    [
                        'adm_result'      => 1,
                        'adm_summary'     => $adminSummary !== '' ? $adminSummary : null,
                        'adm_attachments' => array_merge($keptList, $storedNew),
                        'adm_result_date' => now(),
                        'adm_pic'         => $pic,
                    ]
                );

                $hasRunningApproval = $this->approvalService->activeCycle($sc) !== null;

                if (! $hasRunningApproval) {
                    $poCustomer->loadMissing('quotation');
                    $approverRoleIds = $this->approverRoles->execute('sales_confirmation', $poCustomer->quotation);

                    $this->approvalService->startCycleForRoles($sc, $approverRoleIds);
                }

                return $sc->refresh();
            });
        } catch (Throwable $e) {
            $this->deleteFiles(array_column($storedNew, 'path'));

            throw $e;
        }

        $this->deleteFiles(array_column($removedFromList, 'path'));

        return $sc;
    }

    private function assertSubmittable(PoCustomer $poCustomer): void
    {
        $lockedPoCustomer = PoCustomer::whereKey($poCustomer->getKey())->lockForUpdate()->firstOrFail();

        if ($lockedPoCustomer->sc_process_state !== PoCustomerScProcessState::Cleared) {
            throw new BusinessRuleException('PO Customer belum lolos gerbang Sales Confirmation.');
        }

        $existing = SalesConfirmation::where('po_customer_id', $poCustomer->id)->lockForUpdate()->first();

        if ($existing?->disposisi === SalesConfirmationStatus::InApproval) {
            throw new BusinessRuleException('Sales Confirmation sedang dalam proses approval.');
        }

        if ($existing?->disposisi === SalesConfirmationStatus::Confirmed) {
            throw new BusinessRuleException('Sales Confirmation ini sudah disetujui.');
        }
    }

    private function splitRemoved(array $existingList, array $removedPaths): array
    {
        $kept = [];
        $removed = [];

        foreach ($existingList as $attachment) {
            if (in_array($attachment['path'] ?? null, $removedPaths, true)) {
                $removed[] = $attachment;
            } else {
                $kept[] = $attachment;
            }
        }

        return [$kept, $removed];
    }

    private function storeFiles(SalesConfirmation $sc, array $files): array
    {
        return array_map(function (UploadedFile $file) use ($sc) {
            $path = $file->storeAs(
                "sales-confirmations/{$sc->id}",
                Str::random(20) . '.' . $file->getClientOriginalExtension(),
                'public'
            );

            return ['path' => $path, 'original_name' => $file->getClientOriginalName()];
        }, $files);
    }

    private function deleteFiles(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            Storage::disk('public')->delete($path);
        }
    }
}
