<?php

namespace App\Http\Requests\PoCustomer;

use App\Enums\PoCustomerPaymentType;
use App\Enums\QuotationStatus;
use App\Http\Requests\PoCustomer\Traits\ValidatesPoCustomerItemVolumes;
use App\Models\PoCustomer;
use App\Models\Quotation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePoCustomerRequest extends FormRequest
{
    use ValidatesPoCustomerItemVolumes;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('poCustomer'));
    }

    public function rules(): array
    {
        return [
            'quotation_id'            => 'sometimes|integer|exists:quotations,id',
            'customer_po_number'      => 'required|string|max:50',
            'customer_po_date'        => 'required|date',
            'estimated_delivery_date' => 'required|date',
            'payment_type'            => ['required', Rule::enum(PoCustomerPaymentType::class)],
            'payment_term_days'       => ['required_if:payment_type,CREDIT', 'nullable', 'integer', 'min:1'],
            'customer_po_file'        => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            ...$this->itemRules(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $poCustomer = $this->route('poCustomer')->loadMissing(['quotation.items', 'customer', 'items']);

            $quotation        = $poCustomer->quotation;
            $quotationChanged = $this->filled('quotation_id')
                && (int) $this->input('quotation_id') !== (int) $poCustomer->quotation_id;

            if ($quotationChanged) {
                if ($validator->errors()->has('quotation_id')) {
                    return;
                }

                $replacement      = Quotation::with('items')->find($this->input('quotation_id'));
                $replacementError = $this->replacementError($poCustomer, $replacement, $this->user());

                if ($replacementError) {
                    $validator->errors()->add('quotation_id', $replacementError);

                    return;
                }

                $quotation = $replacement;
            }

            if ($validator->errors()->has('customer_po_date') || ! $quotation || ! $this->filled('customer_po_date')) {
                return;
            }

            if (! $quotation->isValidOn(Carbon::parse($this->input('customer_po_date')))) {
                $validator->errors()->add(
                    'customer_po_date',
                    "Tanggal PO customer harus berada dalam masa berlaku penawaran ({$quotation->validityPeriodLabel()})."
                );

                return;
            }

            if (! $this->hasItemErrors($validator)) {
                $storedVolumes = $quotationChanged ? [] : $poCustomer->items->pluck('volume', 'quotation_item_id')->all();

                $this->validateItems($validator, $quotation, $storedVolumes);
            }
        });
    }

    private function replacementError(PoCustomer $poCustomer, ?Quotation $replacement, User $user): ?string
    {
        if (! $replacement || (int) $replacement->customer_id !== (int) $poCustomer->customer_id) {
            return 'Penawaran harus milik customer yang sama dengan PO Customer.';
        }

        if ($replacement->brand !== $poCustomer->quotation?->brand) {
            return 'Penawaran pengganti harus dari brand yang sama dengan penawaran PO Customer.';
        }

        if ($user->cant($replacement->brand->viewAnyPermission()) && (int) $replacement->user_id !== (int) $user->id) {
            return 'Penawaran ini bukan milik Anda.';
        }

        if ($replacement->status !== QuotationStatus::Approved) {
            return 'PO Customer hanya bisa dibuat dari Penawaran yang sudah disetujui.';
        }

        if (! $replacement->isValidOn(Carbon::today())) {
            return 'Penawaran tidak berlaku hari ini (masa berlaku ' . $replacement->validityPeriodLabel()
                . '). Gunakan penawaran periode berjalan.';
        }

        if (! $poCustomer->customer?->is_verified) {
            return 'PO Customer hanya bisa dibuat untuk customer yang sudah terverifikasi (KYC).';
        }

        return null;
    }
}
