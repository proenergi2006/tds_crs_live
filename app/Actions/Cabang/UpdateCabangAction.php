<?php

namespace App\Actions\Cabang;

use App\Enums\DocumentType;
use App\Exceptions\BusinessRuleException;
use App\Models\Cabang;
use App\Models\DocumentSequence;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateCabangAction
{
    public function execute(Cabang $cabang, array $validated, User $user): Cabang
    {
        return DB::transaction(function () use ($cabang, $validated, $user) {
            $locked  = Cabang::whereKey($cabang->getKey())->lockForUpdate()->firstOrFail();
            $current = $locked->inisial_cabang;

            if ($this->initialIsLocked($current, $validated['inisial_cabang'])) {
                throw new BusinessRuleException(
                    'Inisial cabang sudah dipakai pada penomoran dokumen dan tidak dapat diubah.'
                );
            }

            $locked->update([
                ...$validated,
                'lastupdate_time' => now(),
                'lastupdate_by'   => $user->name,
            ]);

            return $locked->refresh();
        });
    }

    private function initialIsLocked(?string $current, string $requested): bool
    {
        if ($current === null || $current === '' || $requested === $current) {
            return false;
        }

        return DocumentSequence::where('scope_key', $current)
            ->where('document_type', '!=', DocumentType::PoSupplier->value)
            ->exists();
    }
}
