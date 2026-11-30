<?php

namespace App\Actions\PoCustomer;

use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeletePoCustomerAction
{
    public function execute(PoCustomer $poCustomer): void
    {
        $attachmentPath = DB::transaction(function () use ($poCustomer) {
            $locked = PoCustomer::whereKey($poCustomer->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->is_locked) {
                throw new BusinessRuleException(
                    'PO Customer tidak bisa dihapus karena sudah masuk proses Sales Confirmation.'
                );
            }

            if ($locked->deliveryPlans()->exists()) {
                throw new BusinessRuleException('PO Customer tidak bisa dihapus karena sudah memiliki Delivery Plan.');
            }

            if ($locked->closures()->exists()) {
                throw new BusinessRuleException('PO Customer tidak bisa dihapus karena sudah memiliki pengajuan penutupan.');
            }

            $locked->items()->delete();
            $locked->delete();

            return $locked->customer_po_file_path;
        });

        if ($attachmentPath) {
            Storage::disk('public')->delete($attachmentPath);
        }
    }
}
