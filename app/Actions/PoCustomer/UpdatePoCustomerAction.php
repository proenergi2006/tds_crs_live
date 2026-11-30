<?php

namespace App\Actions\PoCustomer;

use App\Actions\PoCustomer\Traits\StoresPoCustomerAttachment;
use App\Actions\PoCustomer\Traits\SyncsPoCustomerItems;
use App\Enums\PoCustomerPaymentType;
use App\Enums\PoCustomerScProcessState;
use App\Enums\QuotationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UpdatePoCustomerAction
{
    use StoresPoCustomerAttachment;
    use SyncsPoCustomerItems;

    public function execute(
        PoCustomer $poCustomer,
        array $validated,
        ?UploadedFile $customerPoFile,
        User $user
    ): PoCustomer {
        $newAttachment = $customerPoFile ? $this->storeAttachment($customerPoFile) : null;
        $oldPath       = null;

        try {
            $updated = DB::transaction(function () use ($poCustomer, $validated, $newAttachment, $user, &$oldPath) {
                $locked = PoCustomer::whereKey($poCustomer->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->is_locked) {
                    throw new BusinessRuleException('PO Customer sudah terkunci dan tidak bisa diubah.');
                }

                if ($locked->deliveryPlans()->exists()) {
                    throw new BusinessRuleException('PO Customer sudah memiliki Delivery Plan sehingga item tidak bisa diubah.');
                }

                $data = Arr::except($validated, ['customer_po_file', 'items', 'quotation_id']);

                $data['payment_term_days'] = $validated['payment_type'] === PoCustomerPaymentType::Credit->value
                    ? $validated['payment_term_days']
                    : null;

                $targetId         = (int) ($validated['quotation_id'] ?? $locked->quotation_id);
                $quotationChanged = $targetId !== (int) $locked->quotation_id;
                $replacement      = $quotationChanged ? $this->lockReplacement($targetId) : null;
                $quotationItems   = ($replacement ?? $locked->quotation)->items()->orderBy('id')->get();

                if ($quotationChanged) {
                    $data['quotation_id'] = $targetId;
                    $data['ppn_rate']     = $replacement->ppn_rate;
                }

                if ($newAttachment) {
                    $oldPath = $locked->customer_po_file_path;
                    $data    = [...$data, ...$newAttachment];
                }

                if ($locked->sc_process_state === PoCustomerScProcessState::Blocked) {
                    $data['sc_process_state'] = null;
                }

                $data['updated_by'] = $user->id;

                $locked->update($data);

                if ($quotationChanged) {
                    $locked->items()->delete();
                }

                $this->syncItems($locked, $quotationItems, $validated['items']);

                return $locked->refresh();
            });
        } catch (Throwable $e) {
            if ($newAttachment) {
                Storage::disk('public')->delete($newAttachment['customer_po_file_path']);
            }

            throw $e;
        }

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $updated;
    }

    private function lockReplacement(int $quotationId): Quotation
    {
        $quotation = Quotation::whereKey($quotationId)->lockForUpdate()->firstOrFail();

        if ($quotation->status !== QuotationStatus::Approved) {
            throw new BusinessRuleException('Penawaran ini sudah tidak berstatus disetujui.');
        }

        return $quotation;
    }
}
