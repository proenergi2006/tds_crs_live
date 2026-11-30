<?php

namespace App\Http\Requests\Delivery;

use App\Http\Requests\Delivery\Traits\ValidatesDeliveryPlanPayload;
use App\Models\DeliveryPlan;
use App\Queries\DeliverableLcrQuery;
use Illuminate\Foundation\Http\FormRequest;

class StoreDeliveryPlanRequest extends FormRequest
{
    use ValidatesDeliveryPlanPayload;

    public function authorize(): bool
    {
        return $this->user()->can('create', [DeliveryPlan::class, $this->route('poCustomer')]);
    }

    public function rules(DeliverableLcrQuery $lcrQuery): array
    {
        return $this->deliveryPlanRules(
            $this->route('poCustomer'),
            ['required', 'date', 'after_or_equal:today'],
            $lcrQuery
        );
    }

    public function messages(): array
    {
        return $this->deliveryPlanMessages();
    }
}
