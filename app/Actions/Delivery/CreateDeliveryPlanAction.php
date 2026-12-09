<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\ManagesDeliveryPlanItems;
use App\Actions\Traits\ResolvesPoCustomerBranchCode;
use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\DocumentType;
use App\Models\DeliveryPlan;
use App\Models\PoCustomer;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use Illuminate\Support\Facades\DB;

class CreateDeliveryPlanAction
{
    use ManagesDeliveryPlanItems;
    use ResolvesPoCustomerBranchCode;

    public function __construct(private readonly DocumentNumberGenerator $numberGenerator)
    {
    }

    public function execute(PoCustomer $poCustomer, array $validated, User $user): DeliveryPlan
    {
        return DB::transaction(function () use ($poCustomer, $validated, $user) {
            $locked = $this->lockPoCustomer((int) $poCustomer->getKey());

            $this->assertPoCustomerPlannable($locked);
            $this->assertWithinPoCustomerRemaining($locked, $validated['items']);

            $number = $this->numberGenerator->next(DocumentType::SalesOrder, $this->poCustomerBranchCode($locked), now());

            $plan = DeliveryPlan::create([
                'number' => $number,
                'po_customer_id' => $locked->id,
                'customer_lcr_id' => $validated['customer_lcr_id'],
                'planned_date' => $validated['planned_date'],
                'notes' => $validated['notes'] ?? null,
                'allocation_request_status' => DeliveryPlanAllocationRequestStatus::Draft,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->syncItems($plan, $validated['items']);

            return $plan;
        });
    }
}
