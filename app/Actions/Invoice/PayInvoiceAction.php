<?php

namespace App\Actions\Invoice;

use App\Enums\InvoicePaymentRecordStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PayInvoiceAction
{
    public const ACTIVE_PAYMENT_INDEX = 'invoice_payments_invoice_active_unique';

    public function execute(Invoice $invoice, array $data, ?UploadedFile $proof, User $user): Invoice
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($invoice, $data, $proof, $user, &$storedPath) {
                $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

                $this->assertPayable($locked);

                $storedPath = $proof?->store(InvoicePayment::FILE_DIRECTORY, InvoicePayment::FILE_DISK);

                InvoicePayment::create([
                    'invoice_id'        => $locked->id,
                    'paid_at'           => $data['paid_at'],
                    'amount'            => $locked->total,
                    'bank_account_code' => $data['bank_account_code'],
                    'bank_reference'    => $data['bank_reference'] ?? null,
                    'notes'             => $data['notes'] ?? null,
                    'proof_path'        => $storedPath,
                    'proof_name'        => $proof?->getClientOriginalName(),
                    'status'            => InvoicePaymentRecordStatus::Active,
                    'created_by'        => $user->id,
                ]);

                $locked->forceFill(['settled_amount' => $locked->total, 'updated_by' => $user->id])->save();

                return $locked;
            });
        } catch (UniqueConstraintViolationException $e) {
            $this->discardProof($storedPath);

            if (! str_contains($e->getMessage(), self::ACTIVE_PAYMENT_INDEX)) {
                throw $e;
            }

            throw new BusinessRuleException('Invoice sudah dibayar.', 409);
        } catch (Throwable $e) {
            $this->discardProof($storedPath);

            throw $e;
        }
    }

    private function assertPayable(Invoice $invoice): void
    {
        if ($invoice->isCancelled()) {
            throw new BusinessRuleException('Invoice sudah dibatalkan.', 409);
        }

        $alreadyPaid = InvoicePayment::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', InvoicePaymentRecordStatus::Active->value)
            ->exists();

        if ($alreadyPaid) {
            throw new BusinessRuleException('Invoice sudah dibayar.', 409);
        }
    }

    private function discardProof(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(InvoicePayment::FILE_DISK)->delete($path);
        }
    }
}
