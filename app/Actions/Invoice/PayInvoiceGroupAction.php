<?php

namespace App\Actions\Invoice;

use App\Enums\InvoicePaymentRecordStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Invoice;
use App\Models\InvoiceGroup;
use App\Models\InvoicePayment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PayInvoiceGroupAction
{
    public function execute(InvoiceGroup $group, array $data, ?UploadedFile $proof, User $user): InvoiceGroup
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($group, $data, $proof, $user, &$storedPath) {
                $members = Invoice::query()
                    ->where('invoice_group_id', $group->getKey())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $payable = $this->payableMembers($members);

                if ($payable->isEmpty()) {
                    throw new BusinessRuleException('Tidak ada invoice di kelompok ini yang bisa dibayar.', 409);
                }

                $storedPath = $proof?->store(InvoicePayment::FILE_DIRECTORY, InvoicePayment::FILE_DISK);

                foreach ($payable as $invoice) {
                    InvoicePayment::create([
                        'invoice_id'        => $invoice->id,
                        'invoice_group_id'  => $group->id,
                        'paid_at'           => $data['paid_at'],
                        'amount'            => $invoice->total,
                        'bank_account_code' => $data['bank_account_code'],
                        'bank_reference'    => $data['bank_reference'] ?? null,
                        'notes'             => $data['notes'] ?? null,
                        'proof_path'        => $storedPath,
                        'proof_name'        => $proof?->getClientOriginalName(),
                        'status'            => InvoicePaymentRecordStatus::Active,
                        'created_by'        => $user->id,
                    ]);

                    $invoice->forceFill(['settled_amount' => $invoice->total, 'updated_by' => $user->id])->save();
                }

                return $group;
            });
        } catch (UniqueConstraintViolationException $e) {
            $this->discardProof($storedPath);

            if (! str_contains($e->getMessage(), PayInvoiceAction::ACTIVE_PAYMENT_INDEX)) {
                throw $e;
            }

            throw new BusinessRuleException('Ada invoice di kelompok ini yang sudah dibayar.', 409);
        } catch (Throwable $e) {
            $this->discardProof($storedPath);

            throw $e;
        }
    }

    private function payableMembers($members)
    {
        $paidInvoiceIds = InvoicePayment::query()
            ->whereIn('invoice_id', $members->pluck('id'))
            ->where('status', InvoicePaymentRecordStatus::Active->value)
            ->pluck('invoice_id')
            ->all();

        return $members
            ->filter(fn (Invoice $invoice) => $invoice->isIssued() && ! in_array($invoice->id, $paidInvoiceIds, true))
            ->values();
    }

    private function discardProof(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(InvoicePayment::FILE_DISK)->delete($path);
        }
    }
}
