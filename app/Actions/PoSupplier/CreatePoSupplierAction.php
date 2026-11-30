<?php

namespace App\Actions\PoSupplier;

use App\Actions\PoSupplier\Traits\ManagesPoSupplierItems;
use App\Actions\Traits\ResolvesUserBranchCode;
use App\Enums\PoSupplierStatus;
use App\Models\PoSupplier;
use App\Models\User;
use App\Support\Tax;
use Illuminate\Support\Facades\DB;

class CreatePoSupplierAction
{
    use ManagesPoSupplierItems;
    use ResolvesUserBranchCode;

    public function execute(array $validated, User $user): PoSupplier
    {
        $this->userBranchCode($user, 'Akun Anda belum terhubung ke cabang yang memiliki inisial.');

        return DB::transaction(function () use ($validated, $user) {
            $poSupplier = PoSupplier::create([
                ...$this->headerAttributes($validated),
                'ppn_rate'   => Tax::PPN_RATE,
                'subtotal'   => 0,
                'ppn_amount' => 0,
                'total'      => 0,
                'status'     => PoSupplierStatus::Draft,
                'created_by' => $user->id,
            ]);

            $this->createItems($poSupplier, $validated['items']);
            $this->assertTotalWithinCapacity($poSupplier);
            $poSupplier->recalculateTotals();

            return $poSupplier->refresh();
        });
    }
}
