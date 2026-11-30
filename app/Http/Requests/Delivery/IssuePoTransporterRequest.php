<?php

namespace App\Http\Requests\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class IssuePoTransporterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('issue', $this->route('poTransporter'));
    }

    public function rules(): array
    {
        return [];
    }
}
