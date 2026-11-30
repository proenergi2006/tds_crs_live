<?php

namespace App\Http\Requests\Delivery;

use App\Http\Requests\Delivery\Traits\ValidatesDeliveryPlanPayload;
use App\Queries\DeliverableLcrQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryPlanRequest extends FormRequest
{
    use ValidatesDeliveryPlanPayload;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('deliveryPlan'));
    }

    public function rules(DeliverableLcrQuery $lcrQuery): array
    {
        return $this->deliveryPlanRules(
            $this->route('deliveryPlan')->poCustomer,
            ['required', 'date', Rule::when(! $this->keepsStoredPlannedDate(), ['after_or_equal:today'])],
            $lcrQuery
        );
    }

    public function messages(): array
    {
        return $this->deliveryPlanMessages();
    }

    private function keepsStoredPlannedDate(): bool
    {
        $input = $this->input('planned_date');

        if (! is_string($input) || strtotime($input) === false) {
            return false;
        }

        return date('Y-m-d', strtotime($input)) === $this->route('deliveryPlan')->planned_date?->toDateString();
    }
}
