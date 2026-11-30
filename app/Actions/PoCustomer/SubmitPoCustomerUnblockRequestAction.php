<?php

namespace App\Actions\PoCustomer;

use App\Enums\DocumentApprovalStatus;
use App\Enums\PoCustomerScProcessState;
use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;
use App\Models\PoCustomerUnblockRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SubmitPoCustomerUnblockRequestAction
{
    public function execute(PoCustomer $poCustomer, array $data, array $files, User $user): PoCustomerUnblockRequest
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($poCustomer, $data, $files, $user, &$stored) {
                $locked = PoCustomer::whereKey($poCustomer->getKey())->lockForUpdate()->firstOrFail();

                $this->assertCanRequestUnblock($locked);

                $this->storeFiles($locked, $files, $stored);

                $unblockRequest = PoCustomerUnblockRequest::create([
                    'po_customer_id' => $locked->id,
                    'reason'         => $data['reason'] ?? null,
                    'attachments'    => $stored,
                    'status'         => DocumentApprovalStatus::Approved,
                    'requested_by'   => $user->id,
                ]);

                $locked->update([
                    'sc_process_state' => PoCustomerScProcessState::Cleared,
                    'updated_by'       => $user->id,
                ]);

                return $unblockRequest;
            });
        } catch (Throwable $e) {
            foreach ($stored as $attachment) {
                Storage::disk('public')->delete($attachment['path']);
            }

            throw $e;
        }
    }

    private function assertCanRequestUnblock(PoCustomer $poCustomer): void
    {
        if ($poCustomer->sc_process_state !== PoCustomerScProcessState::Blocked) {
            throw new BusinessRuleException('Unblock hanya untuk PO Customer yang diblokir kredit.');
        }

        if ($poCustomer->approvedUnblockRequest() !== null) {
            throw new BusinessRuleException('Sudah ada pengajuan Unblock yang disetujui untuk PO Customer ini.');
        }
    }

    private function storeFiles(PoCustomer $poCustomer, array $files, array &$stored): void
    {
        foreach ($files as $file) {
            $path = $file->storeAs(
                "unblock-requests/{$poCustomer->id}",
                Str::random(20) . '.' . $file->getClientOriginalExtension(),
                'public'
            );

            $stored[] = ['path' => $path, 'original_name' => $file->getClientOriginalName()];
        }
    }
}
