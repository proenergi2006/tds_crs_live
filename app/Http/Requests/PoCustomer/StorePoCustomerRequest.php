<?php

namespace App\Http\Requests\PoCustomer;

use App\Enums\PoCustomerPaymentType;
use App\Enums\QuotationStatus;
use App\Http\Requests\PoCustomer\Traits\ValidatesPoCustomerItemVolumes;
use App\Models\Customer;
use App\Models\PoCustomer;
use App\Models\Quotation;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePoCustomerRequest extends FormRequest
{
    use ValidatesPoCustomerItemVolumes;

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user->can('create', PoCustomer::class)) {
            return false;
        }

        $quotation = is_numeric($this->input('quotation_id')) ? Quotation::find($this->input('quotation_id')) : null;

        return $quotation === null || $user->can('createFrom', [PoCustomer::class, $quotation]);
    }

    public function rules(): array
    {
        return [
            'customer_id'             => 'required|exists:customers,id_customer',
            'quotation_id'            => 'required|integer|exists:quotations,id',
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
            if ($validator->errors()->hasAny(['customer_id', 'quotation_id'])) {
                return;
            }

            $quotation = Quotation::with('items')->find($this->input('quotation_id'));

            if (! $quotation) {
                return;
            }

            $error = $this->firstQuotationError($quotation, ! $validator->errors()->has('customer_po_date'));

            if ($error) {
                $validator->errors()->add($error[0], $error[1]);

                return;
            }

            if (! $this->hasItemErrors($validator)) {
                $this->validateItems($validator, $quotation);
            }
        });
    }

    private function firstQuotationError(Quotation $quotation, bool $checkPoDate): ?array
    {
        if ((int) $quotation->customer_id !== (int) $this->input('customer_id')) {
            return ['customer_id', 'Customer tidak sesuai dengan penawaran.'];
        }

        if ($this->user()->cannot('view', $quotation)) {
            return ['quotation_id', 'Penawaran ini bukan milik Anda.'];
        }

        if ($quotation->status !== QuotationStatus::Approved) {
            return ['quotation_id', 'PO Customer hanya bisa dibuat dari Penawaran yang sudah disetujui.'];
        }

        if (! $quotation->isValidOn(Carbon::today())) {
            return [
                'quotation_id',
                'Penawaran tidak berlaku hari ini (masa berlaku ' . $quotation->validityPeriodLabel()
                    . '). Gunakan penawaran periode berjalan.'
            ];
        }

        if (! Customer::find($this->input('customer_id'))?->is_verified) {
            return [
                'customer_id',
                'PO Customer hanya bisa dibuat untuk customer yang sudah terverifikasi (KYC).'
            ];
        }

        if ($checkPoDate && $this->filled('customer_po_date') && ! $quotation->isValidOn(Carbon::parse($this->input('customer_po_date')))) {
            return [
                'customer_po_date',
                "Tanggal PO customer harus berada dalam masa berlaku penawaran ({$quotation->validityPeriodLabel()})."
            ];
        }

        return null;
    }
}
