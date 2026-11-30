<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\CreateDeliveryPlanAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\StoreDeliveryPlanRequest as StoreRequest;
use App\Http\Resources\DeliveryPlanResource;
use App\Http\Resources\PoCustomerDeliveryPlansResource;
use App\Http\Responses\ApiResponse;
use App\Models\CustomerLcr;
use App\Models\DeliveryPlan;
use App\Models\PoCustomer;
use App\Queries\DeliverableLcrQuery;
use App\Queries\DeliveryPlanDetailQuery;
use Illuminate\Http\JsonResponse;

class PoCustomerDeliveryPlanController extends Controller
{
    public function index(PoCustomer $poCustomer, DeliveryPlanDetailQuery $query): JsonResponse
    {
        $this->authorize('viewForPoCustomer', [DeliveryPlan::class, $poCustomer]);

        return ApiResponse::success(
            new PoCustomerDeliveryPlansResource($query->loadPoCustomerPlans($poCustomer)),
            'Delivery Plan PO Customer berhasil dimuat.'
        );
    }

    public function store(
        StoreRequest $request,
        PoCustomer $poCustomer,
        CreateDeliveryPlanAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $plan = $action->execute(
            $poCustomer,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryPlanResource($query->loadDetail($plan)),
            'Delivery Plan berhasil dibuat.',
            201
        );
    }

    public function lcrOptions(PoCustomer $poCustomer, DeliverableLcrQuery $query): JsonResponse
    {
        $this->authorize('create', [DeliveryPlan::class, $poCustomer]);

        $options = $query
            ->forCustomer((int) $poCustomer->customer_id)
            ->with('address')
            ->orderBy('site_name')
            ->get()
            ->map(fn (CustomerLcr $lcr) => [
                'id'                       => $lcr->id_lcr,
                'site_name'                => $lcr->site_name,
                'address'                  => $lcr->address?->address_line,
                'supports_vessel_delivery' => (bool) $lcr->supports_vessel_delivery,
            ])
            ->values()
            ->all();

        return ApiResponse::success(
            $options,
            'Daftar lokasi pengiriman berhasil dimuat.'
        );
    }
}
