<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Support\CompanyBankAccounts;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoicePaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'status'         => $this->status->value,
            'paid_at'        => $this->paid_at->format('Y-m-d'),
            'amount'         => (float) $this->amount,
            'bank_account'   => CompanyBankAccounts::reference($this->bank_account_code)
                ?? ['code' => $this->bank_account_code, 'label' => $this->bank_account_code],
            'bank_reference' => $this->bank_reference,
            'notes'          => $this->notes,
            'has_proof'      => $this->hasProof(),
            'via_group'      => $this->invoiceGroup ? ['id' => $this->invoiceGroup->id, 'number' => $this->invoiceGroup->number] : null,
            'created_at'     => $this->created_at->toIso8601String(),
            'creator'        => $this->userRef($this->creator),
            'cancelled_at'   => $this->cancelled_at?->toIso8601String(),
            'cancel_reason'  => $this->cancel_reason,
            'cancelled_by'   => $this->isCancelled() ? $this->userRef($this->canceller) : null,
        ];
    }

    private function userRef(?User $user): ?array
    {
        return $user ? ['id' => $user->id, 'name' => $user->name] : null;
    }
}
