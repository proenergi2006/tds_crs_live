<?php

namespace App\Queries;

use App\Enums\DocumentType;
use App\Models\Cabang;
use App\Models\DocumentSequence;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class DocumentSequenceIndexQuery
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = DocumentSequence::query()
            ->select('document_sequences.*', 'suppliers.code AS supplier_code', 'suppliers.name AS supplier_name')
            ->leftJoin('suppliers', fn (JoinClause $join) => $join
                ->on(DB::raw('CAST(suppliers.id AS VARCHAR)'), '=', 'document_sequences.scope_key')
                ->where('document_sequences.document_type', DocumentType::PoSupplier->value))
            ->where('document_sequences.period_key', (string) $filters['year']);

        if (($filters['document_type'] ?? null) !== null) {
            $query->where('document_sequences.document_type', $filters['document_type']);
        }

        if (($filters['search'] ?? null) !== null && $filters['search'] !== '') {
            $this->applySearch($query, (string) $filters['search']);
        }

        return $query
            ->orderByDesc('document_sequences.updated_at')
            ->orderByDesc('document_sequences.id')
            ->paginate($filters['per_page']);
    }

    private function applySearch(Builder $query, string $search): void
    {
        $pattern = '%' . addcslashes($search, '\\%_') . '%';

        $query->where(fn (Builder $q) => $q
            ->whereIn('document_sequences.document_type', $this->documentTypesMatching($search))
            ->orWhere(fn (Builder $branchScoped) => $this->whereBranchScopeMatches($branchScoped, $pattern))
            ->orWhere(fn (Builder $supplierScoped) => $this->whereSupplierScopeMatches($supplierScoped, $pattern)));
    }

    private function documentTypesMatching(string $search): array
    {
        return collect(DocumentType::cases())
            ->filter(fn (DocumentType $type) => mb_stripos($type->label(), $search) !== false)
            ->map(fn (DocumentType $type) => $type->value)
            ->values()
            ->all();
    }

    private function whereBranchScopeMatches(Builder $query, string $pattern): void
    {
        $matchingBranchCodes = Cabang::query()
            ->selectRaw('TRIM(inisial_cabang)')
            ->where('nama_cabang', 'ilike', $pattern)
            ->whereNotNull('inisial_cabang');

        $query
            ->where('document_sequences.document_type', '!=', DocumentType::PoSupplier->value)
            ->where(fn (Builder $q) => $q
                ->where('document_sequences.scope_key', 'ilike', $pattern)
                ->orWhereIn('document_sequences.scope_key', $matchingBranchCodes));
    }

    private function whereSupplierScopeMatches(Builder $query, string $pattern): void
    {
        $query
            ->where('document_sequences.document_type', DocumentType::PoSupplier->value)
            ->where(fn (Builder $q) => $q
                ->where('suppliers.code', 'ilike', $pattern)
                ->orWhere('suppliers.name', 'ilike', $pattern)
                ->orWhere(fn (Builder $unmatched) => $unmatched
                    ->whereNull('suppliers.id')
                    ->where('document_sequences.scope_key', 'ilike', $pattern)));
    }
}
