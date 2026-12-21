<?php

namespace App\Actions\Invoice;

use App\Enums\InvoiceStatus;
use App\Enums\InvoicePaymentRecordStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelInvoiceAction
{
    public function execute(Invoice $invoice, string $reason, User $user): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $user) {
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw new BusinessRuleException('Invoice sudah dibatalkan.', 409);
            }

            $hasActivePayment = InvoicePayment::query()
                ->where('invoice_id', $locked->id)
                ->where('status', InvoicePaymentRecordStatus::Active->value)
                ->exists();

            if ($hasActivePayment) {
                throw new BusinessRuleException('Invoice sudah dibayar. Batalkan pembayarannya lebih dulu.', 409);
            }

            $locked->update([
                'status'        => InvoiceStatus::Cancelled,
                'cancelled_at'  => now(),
                'cancelled_by'  => $user->id,
                'cancel_reason' => $reason,
                'updated_by'    => $user->id,
            ]);

            return $locked;
        });
    }
}
