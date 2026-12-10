<?php

namespace App\Policies;

use App\Models\DeliveryPlan;
use App\Models\PoCustomer;
use App\Models\User;

class DeliveryPlanPolicy
{
    private const VIEW_ALL_PERMISSION = 'logistik.delivery-plan.view';

    private const ALLOCATION_VIEW_PERMISSION = 'stock-allocation.view';

    private const TRIP_MANAGE_PERMISSION = 'dispatch.manage';

    private const ALLOCATION_MANAGE_PERMISSION = 'stock-allocation.manage';

    public function viewAny(User $user): bool
    {
        return $user->can(self::VIEW_ALL_PERMISSION);
    }

    public function view(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $user->can(self::VIEW_ALL_PERMISSION);
    }

    public function viewForPoCustomer(User $user, PoCustomer $poCustomer): bool
    {
        return $user->can(self::VIEW_ALL_PERMISSION) || $poCustomer->isWritableBy($user);
    }

    public function create(User $user, PoCustomer $poCustomer): bool
    {
        return $poCustomer->isWritableBy($user);
    }

    public function update(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $deliveryPlan->poCustomer->isWritableBy($user);
    }

    public function delete(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $deliveryPlan->poCustomer->isWritableBy($user);
    }

    public function viewTrips(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $this->view($user, $deliveryPlan) || $user->can(self::ALLOCATION_VIEW_PERMISSION);
    }

    public function viewScheduleDetail(User $user): bool
    {
        return $user->can(self::VIEW_ALL_PERMISSION) || $user->can(self::ALLOCATION_VIEW_PERMISSION);
    }

    public function manageTrips(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $user->can(self::TRIP_MANAGE_PERMISSION);
    }

    public function submitAllocation(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $user->can(self::TRIP_MANAGE_PERMISSION);
    }

    public function withdrawAllocation(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $user->can(self::TRIP_MANAGE_PERMISSION);
    }

    public function rejectAllocation(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $user->can(self::ALLOCATION_MANAGE_PERMISSION);
    }
}
