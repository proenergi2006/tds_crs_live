<?php

namespace App\Http\Requests\MasterData\Traits;

use Illuminate\Validation\Rule;

trait ValidatesSupplierAttributes
{
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['npwp_number', 'nib_number', 'sppkp_number'] as $field) {
            $digits = preg_replace('/\D/', '', (string) $this->input($field));

            $normalized[$field] = $digits === '' ? null : $digits;
        }

        $this->merge($normalized);
    }

    protected function supplierRules(?int $ignoreId): array
    {
        $fileRules = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'];

        return [
            'name'                     => ['required', 'string', 'max:255'],
            'code'                     => ['required', 'string', 'max:10', Rule::unique('suppliers', 'code')->ignore($ignoreId)],
            'notes'                    => ['nullable', 'string'],
            'address'                  => ['nullable', 'string', 'max:1000'],
            'npwp_number'              => ['nullable', 'regex:/^\d{16}$/'],
            'nib_number'               => ['nullable', 'digits_between:10,20'],
            'sppkp_number'             => ['nullable', 'digits_between:8,20'],
            'npwp_file'                => $fileRules,
            'nib_file'                 => $fileRules,
            'sppkp_file'               => $fileRules,
            'bank_account_letter_file' => $fileRules,
            'company_profile_file'     => $fileRules,
        ];
    }

    public function messages(): array
    {
        return [
            'npwp_number.regex'           => 'NPWP harus 16 digit angka.',
            'nib_number.digits_between'   => 'Nomor NIB/TDP/SIUP harus 10–20 digit.',
            'sppkp_number.digits_between' => 'Nomor SPPKP harus 8–20 digit.',
            'code.unique'                 => 'Kode supplier sudah dipakai.',
        ];
    }
}
