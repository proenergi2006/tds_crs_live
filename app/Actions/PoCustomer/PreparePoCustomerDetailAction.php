<?php

namespace App\Actions\PoCustomer;

use App\Enums\DocumentApprovalStatus;
use App\Enums\PoCustomerClosureStatus;
use App\Enums\PoCustomerPaymentType;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Models\User;
use App\Queries\DeliveryPlanStatusQuery;
use App\Queries\CustomerReceivableQuery;
use App\Queries\PoCustomerBillingQuery;
use App\Queries\PoCustomerProgressQuery;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PreparePoCustomerDetailAction
{
    private const CREDIT_POSITION_KEYS = ['limit', 'ar_outstanding', 'order_value', 'remaining_after_order', 'is_over_limit'];

    public function __construct(
        private readonly BuildPoCustomerInsightsAction $insights,
        private readonly DeliveryPlanStatusQuery $statusQuery,
        private readonly PoCustomerProgressQuery $progressQuery,
        private readonly PoCustomerBillingQuery $billingQuery,
        private readonly CustomerReceivableQuery $receivables
    ) {
    }

    public function execute(PoCustomer $poCustomer, User $user): array
    {
        $this->loadRelations($poCustomer);

        return [
            ...$this->insights->execute($poCustomer, $user),
            'progress'        => $this->progressQuery->forPoCustomer($poCustomer),
            'credit_position' => $this->creditPosition($poCustomer, $user),
            'billing'         => $this->billingQuery->forPoCustomer($poCustomer),
        ];
    }

    private function loadRelations(PoCustomer $poCustomer): void
    {
        $poCustomer->load([
            'customer:id_customer,customer_code,company_name',
            'customer.latestApprovedVerification',
            'customer.adminArnya',
            'creator:id,name',
            'quotation',
            'quotation.customerContact',
            'quotation.latestDocumentApproval.steps.actor',
            'quotation.latestDocumentApproval.steps.role',
            'items' => fn (HasMany $items) => $this->statusQuery->withItemDeliveryVolumes($items),
            ...array_map(fn (string $relation) => "items.{$relation}", PoCustomerItem::PRODUCT_RELATIONS),
            'salesConfirmation.approval',
            'salesConfirmation.documentApprovals.steps.templateStep',
            'salesConfirmation.documentApprovals.steps.actor',
            'salesConfirmation.documentApprovals.steps.role',
            'closures' => fn (HasMany $closures) => $closures->latest('id'),
            'closures.creator:id,name',
            'closures.latestDocumentApproval.steps.templateStep',
            'closures.latestDocumentApproval.steps.actor',
            'closures.latestDocumentApproval.steps.role',
        ]);

        $poCustomer->loadExists([
            'closures as has_approved_closure' => fn ($closures) => $closures
                ->where('status', PoCustomerClosureStatus::Approved),
        ]);

        $sc = $poCustomer->salesConfirmation;
        $sc?->setRelation('latestDocumentApproval', $sc->documentApprovals->sortByDesc('id_approval')->first());
    }

    private function creditPosition(PoCustomer $poCustomer, User $user): ?array
    {
        if ($poCustomer->payment_type !== PoCustomerPaymentType::Credit || ! $user->can('viewCreditPosition', $poCustomer)) {
            return null;
        }

        return array_intersect_key($poCustomer->creditPosition($this->receivables), array_flip(self::CREDIT_POSITION_KEYS));
    }
}
