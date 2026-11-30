<?php

namespace App\Actions\Terminal;

use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplier;
use App\Models\Terminal;
use Illuminate\Support\Facades\DB;

class DeleteTerminalAction
{
    public function execute(Terminal $terminal): void
    {
        DB::transaction(function () use ($terminal) {
            $locked = Terminal::whereKey($terminal->getKey())->lockForUpdate()->firstOrFail();

            if (PoSupplier::where('terminal_id', $locked->id_terminal)->exists()) {
                throw new BusinessRuleException(
                    'Terminal tidak dapat dihapus karena dipakai PO Supplier.',
                    409
                );
            }

            $locked->delete();
        });
    }
}
