<?php

namespace App\Actions\PoCustomer;

use App\Enums\PoCustomerPaymentType;
use App\Enums\PoCustomerScProcessState;
use App\Exceptions\BusinessRuleException;
use App\Models\PoCustomer;
use App\Models\User;
use App\Queries\CustomerReceivableQuery;
use Illuminate\Support\Facades\DB;

class ProcessSalesConfirmationGateAction
{
    public function __construct(private readonly CustomerReceivableQuery $receivables)
    {
    }

    public function execute(PoCustomer $poCustomer, User $user): array
    {
        return DB::transaction(function () use ($poCustomer, $user) {
            $locked = PoCustomer::whereKey($poCustomer->getKey())->lockForUpdate()->firstOrFail();

            $this->assertProcessable($locked);

            $position = $locked->creditPosition($this->receivables);

            if ($locked->payment_type !== PoCustomerPaymentType::Credit) {
                $creditLimit = null;
                $exposure    = null;
                $headroom    = null;
                $state       = PoCustomerScProcessState::Cleared;
            } else {
                $creditLimit = $position['limit'];
                $exposure    = $position['ar_outstanding'];
                $headroom    = $position['headroom'];
                $state       = $position['is_over_limit']
                    ? PoCustomerScProcessState::Blocked
                    : PoCustomerScProcessState::Cleared;
            }

            $locked->update([
                'sc_process_state' => $state,
                'returned_note'    => null,
                'updated_by'       => $user->id,
            ]);

            return [
                'sc_process_state'     => $state,
                'nilai_order'          => $position['order_value'],
                'current_credit_limit' => $creditLimit,
                'exposure'             => $exposure,
                'headroom'             => $headroom,
            ];
        });
    }

    private function assertProcessable(PoCustomer $poCustomer): void
    {
        if ($poCustomer->sc_process_state === PoCustomerScProcessState::Cleared) {
            throw new BusinessRuleException('Limit kredit PO Customer ini sudah dinyatakan mencukupi.');
        }
    }
}
