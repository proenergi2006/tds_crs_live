<?php

namespace App\Http\Requests\Delivery;

class UpdatePoTransporterRequest extends StorePoTransporterRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('poTransporter'));
    }

    protected function deliveryPlanId(): int
    {
        return $this->route('poTransporter')->delivery_plan_id;
    }
}
