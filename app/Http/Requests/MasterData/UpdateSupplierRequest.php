<?php

namespace App\Http\Requests\MasterData;

use App\Http\Requests\MasterData\Traits\ValidatesSupplierAttributes;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends FormRequest
{
    use ValidatesSupplierAttributes;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('supplier'));
    }

    public function rules(): array
    {
        return [
            ...$this->supplierRules($this->route('supplier')->id),
            'remove_npwp_file'                => ['sometimes', 'boolean'],
            'remove_nib_file'                 => ['sometimes', 'boolean'],
            'remove_sppkp_file'               => ['sometimes', 'boolean'],
            'remove_bank_account_letter_file' => ['sometimes', 'boolean'],
            'remove_company_profile_file'     => ['sometimes', 'boolean'],
        ];
    }
}
