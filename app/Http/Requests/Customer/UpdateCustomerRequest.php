<?php

namespace App\Http\Requests\Customer;

use App\Enums\CustomerIncoterm;
use App\Enums\CustomerPaymentTerm;
use App\Enums\CustomerPaymentTermBasis;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateCustomerRequest extends FormRequest
{
    private const SECTIONS = ['corporate', 'head_office', 'npwp', 'payment'];

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('customer'));
    }

    public function rules(): array
    {
        return [
            'corporate'                         => ['nullable', 'array'],
            'corporate.email'                   => [
                'nullable',
                'email',
                Rule::unique('customers', 'email')->ignore($this->route('customer'), 'id_customer'),
            ],
            'corporate.phone'                   => ['nullable', 'string', 'max:50'],
            'corporate.customer_type'           => ['nullable', 'string', 'max:100'],
            'corporate.company_name'            => ['nullable', 'string', 'max:255'],
            'corporate.customer_code'           => ['nullable', 'string', 'max:50'],
            'corporate.website'                 => ['nullable', 'string', 'max:255'],
            'corporate.business_type'           => ['nullable', 'string', 'max:100'],
            'corporate.business_type_other'     => ['nullable', 'string', 'max:255'],
            'corporate.ownership_type'          => ['nullable', 'string', 'max:100'],
            'corporate.ownership_type_other'    => ['nullable', 'string', 'max:255'],
            'corporate.parent_company'          => ['nullable', 'string', 'max:255'],
            'corporate.id_cabang'               => ['nullable', 'exists:cabangs,id_cabang'],
            'corporate.inco_terms'              => ['nullable', new Enum(CustomerIncoterm::class)],
            'corporate.inco_terms_other'        => ['nullable', 'string', 'max:255'],
            ...$this->addressRules('head_office'),
            ...$this->addressRules('npwp'),
            'payment'                           => ['nullable', 'array'],
            'payment.payment_schedule'          => ['nullable', 'string', 'max:50'],
            'payment.payment_schedule_other'    => ['nullable', 'string', 'max:255'],
            'payment.payment_method'            => ['nullable', 'string', 'max:50'],
            'payment.payment_method_other'      => ['nullable', 'string', 'max:255'],
            'payment.invoice'                   => ['nullable', 'boolean'],
            'payment.extra_notes'               => ['nullable', 'string'],
            'payment.bank_name'                 => ['nullable', 'string', 'max:150'],
            'payment.currency'                  => ['nullable', 'string', 'max:10'],
            'payment.bank_address'              => ['nullable', 'string'],
            'payment.account_number'            => ['nullable', 'string', 'max:50'],
            'payment.credit_facility'           => ['nullable', 'boolean'],
            'payment.creditor'                  => ['nullable', 'string', 'max:150'],
            'payment.payment_term'              => ['nullable', new Enum(CustomerPaymentTerm::class)],
            'payment.payment_term_days'         => ['nullable', 'integer', 'min:0'],
            'payment.payment_term_basis'        => ['nullable', new Enum(CustomerPaymentTermBasis::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->hasAnySection()) {
                return;
            }

            $validator->errors()->add('corporate', 'Minimal satu section data customer harus dikirim.');
        });
    }

    private function addressRules(string $section): array
    {
        return [
            $section                  => ['nullable', 'array'],
            "{$section}.address_line" => [Rule::requiredIf(fn () => is_array($this->input($section))), 'string'],
            "{$section}.province_id"  => ['nullable', 'string', 'exists:provinces,id'],
            "{$section}.regency_id"   => ['nullable', 'string', 'exists:regencies,id'],
            "{$section}.district_id"  => ['nullable', 'string', 'exists:districts,id'],
            "{$section}.village_id"   => ['nullable', 'string', 'exists:villages,id'],
            "{$section}.postal_code"  => ['nullable', 'string', 'max:20'],
        ];
    }

    private function hasAnySection(): bool
    {
        foreach (self::SECTIONS as $section) {
            if (is_array($this->input($section))) {
                return true;
            }
        }

        return false;
    }
}
