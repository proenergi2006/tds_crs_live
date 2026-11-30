<?php

namespace App\Http\Requests\DocumentSequence;

use App\Enums\DocumentType;
use App\Models\DocumentSequence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentSequenceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', DocumentSequence::class);
    }

    public function rules(): array
    {
        return [
            'document_type' => ['nullable', Rule::enum(DocumentType::class)],
            'year'          => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'search'        => ['nullable', 'string', 'max:100'],
            'per_page'      => ['nullable', 'integer', 'min:10', 'max:100'],
            'page'          => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filters(): array
    {
        $validated = $this->validated();

        return [
            ...$validated,
            'year'     => (int) ($validated['year'] ?? now()->year),
            'per_page' => (int) ($validated['per_page'] ?? 25),
        ];
    }
}
