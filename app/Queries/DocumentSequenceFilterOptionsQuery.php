<?php

namespace App\Queries;

use App\Enums\DocumentType;
use App\Models\DocumentSequence;

class DocumentSequenceFilterOptionsQuery
{
    public function get(): array
    {
        return [
            'document_types' => $this->documentTypes(),
            'years'          => $this->years(),
        ];
    }

    private function documentTypes(): array
    {
        return array_map(
            static fn (DocumentType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            DocumentType::cases()
        );
    }

    private function years(): array
    {
        return DocumentSequence::query()
            ->distinct()
            ->pluck('period_key')
            ->map(static fn (string $period): int => (int) $period)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }
}
