<?php

namespace App\Actions\PoCustomer;

use App\Actions\PoCustomer\Traits\StoresPoCustomerAttachment;
use App\Actions\PoCustomer\Traits\SyncsPoCustomerItems;
use App\Enums\PoCustomerPaymentType;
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

class CreatePoCustomerAction
{
    use StoresPoCustomerAttachment;
    use SyncsPoCustomerItems;

    public function execute(array $validated, ?UploadedFile $customerPoFile, User $user): PoCustomer
    {
        $attachment = $customerPoFile
            ? $this->storeAttachment($customerPoFile)
            : ['customer_po_file_path' => '', 'customer_po_file_name' => ''];

        try {
            return DB::transaction(function () use ($validated, $attachment, $user) {
                $quotation = Quotation::whereKey($validated['quotation_id'])->lockForUpdate()->firstOrFail();

                if ($quotation->status !== QuotationStatus::Approved) {
                    throw new BusinessRuleException('Penawaran ini sudah tidak berstatus disetujui.');
                }

                $quotationItems = $quotation->items()->orderBy('id')->get();

                $poCustomer = PoCustomer::create([
                    ...Arr::only($validated, [
                        'customer_id',
                        'quotation_id',
                        'customer_po_number',
                        'customer_po_date',
                        'estimated_delivery_date',
                        'payment_type',
                    ]),
                    'ppn_rate'          => $quotation->ppn_rate,
                    'payment_term_days' => $validated['payment_type'] === PoCustomerPaymentType::Credit->value
                        ? $validated['payment_term_days']
                        : null,
                    'created_by'        => $user->id,
                    ...$attachment,
                ]);

                $this->syncItems($poCustomer, $quotationItems, $validated['items']);

                return $poCustomer->refresh();
            });
        } catch (Throwable $e) {
            if ($customerPoFile) {
                Storage::disk('public')->delete($attachment['customer_po_file_path']);
            }

            throw $e;
        }
    }
}
