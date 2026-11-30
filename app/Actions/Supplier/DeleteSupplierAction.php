<?php

namespace App\Actions\Supplier;

use App\Exceptions\BusinessRuleException;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class DeleteSupplierAction
{
    public function execute(Supplier $supplier): void
    {
        $paths = DB::transaction(function () use ($supplier) {
            $locked = Supplier::whereKey($supplier->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->hasUsage()) {
                throw new BusinessRuleException(
                    'Supplier tidak dapat dihapus karena sudah memiliki PO, pergerakan stok, atau alokasi stok. Nonaktifkan saja.',
                    409
                );
            }

            $paths = collect(Supplier::DOCUMENT_COLUMNS)
                ->map(fn (string $column) => $locked->{$column})
                ->filter()
                ->values()
                ->all();

            $locked->delete();

            return $paths;
        });

        if ($paths !== []) {
            Supplier::deleteStoredDocuments($paths);
        }
    }
}
