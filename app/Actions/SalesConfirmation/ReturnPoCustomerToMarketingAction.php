<?php

namespace App\Actions\SalesConfirmation;

use App\Enums\PoCustomerScProcessState;
use App\Enums\SalesConfirmationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;
use App\Models\SalesConfirmation;
use App\Models\SalesConfirmationApproval;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReturnPoCustomerToMarketingAction
{
    public function execute(PoCustomer $poCustomer, User $user, string $note): PoCustomer
    {
        $attachmentPaths = DB::transaction(function () use ($poCustomer, $user, $note) {
            $locked = PoCustomer::whereKey($poCustomer->getKey())->lockForUpdate()->firstOrFail();

            $this->assertReturnable($locked);

            $paths = $this->attachmentPaths($locked);

            SalesConfirmation::where('po_customer_id', $locked->id)->delete();

            $locked->update([
                'sc_process_state' => null,
                'returned_note'    => $note,
                'updated_by'       => $user->id,
            ]);

            return $paths;
        });

        foreach ($attachmentPaths as $path) {
            Storage::disk('public')->delete($path);
        }

        return $poCustomer->refresh();
    }

    private function assertReturnable(PoCustomer $poCustomer): void
    {
        if ($poCustomer->sc_process_state !== PoCustomerScProcessState::Cleared) {
            throw new BusinessRuleException('PO Customer belum lolos gerbang Sales Confirmation.');
        }

        $disposisi = SalesConfirmation::where('po_customer_id', $poCustomer->id)->lockForUpdate()->first()?->disposisi;

        if ($disposisi === SalesConfirmationStatus::InApproval) {
            throw new BusinessRuleException('Sales Confirmation sedang dalam proses approval.');
        }

        if ($disposisi === SalesConfirmationStatus::Confirmed) {
            throw new BusinessRuleException('Sales Confirmation sudah disetujui.');
        }
    }

    private function attachmentPaths(PoCustomer $poCustomer): array
    {
        $scIds = SalesConfirmation::where('po_customer_id', $poCustomer->id)->pluck('id');

        return SalesConfirmationApproval::whereIn('id_sales', $scIds)
            ->pluck('adm_attachments')
            ->flatten(1)
            ->pluck('path')
            ->filter()
            ->values()
            ->all();
    }
}
