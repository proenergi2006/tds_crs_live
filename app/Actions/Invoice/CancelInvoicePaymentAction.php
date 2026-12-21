<?php

namespace App\Actions\Invoice;

use App\Enums\InvoicePaymentRecordStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelInvoicePaymentAction
{
    public function execute(InvoicePayment $payment, string $reason, User $user): Invoice
    {
        return DB::transaction(function () use ($payment, $reason, $user) {
            $lockedPayment = InvoicePayment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedPayment->isCancelled()) {
                throw new BusinessRuleException('Pembayaran sudah dibatalkan.', 409);
            }

            $invoice = Invoice::query()->whereKey($lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();

            $lockedPayment->update([
                'status'        => InvoicePaymentRecordStatus::Cancelled,
                'cancelled_at'  => now(),
                'cancelled_by'  => $user->id,
                'cancel_reason' => $reason,
                'updated_by'    => $user->id,
            ]);

            $invoice->forceFill(['settled_amount' => '0.00', 'updated_by' => $user->id])->save();

            return $invoice;
        });
    }
}
