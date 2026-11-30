<?php

namespace App\Policies;

use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\User;

class DeliveryOrderPolicy
{
    private const DISPATCH_PERMISSION = 'dispatch.manage';

    private const PROOF_PERMISSION = 'proof-of-delivery.manage';

    public function viewAny(User $user): bool
    {
        return $this->handlesDelivery($user) && $user->can('viewScheduleDetail', DeliveryPlan::class);
    }

    public function printDeliveryOrders(User $user): bool
    {
        return $this->handlesDelivery($user);
    }

    public function dispatch(User $user, DeliveryOrder $deliveryOrder): bool
    {
        return $user->can(self::DISPATCH_PERMISSION);
    }

    public function cancelDispatch(User $user, DeliveryOrder $deliveryOrder): bool
    {
        return $user->can(self::DISPATCH_PERMISSION);
    }

    public function viewDeliveryOrder(User $user, DeliveryOrder $deliveryOrder): bool
    {
        return $this->handlesDelivery($user);
    }

    public function recordProofOfDelivery(User $user, DeliveryOrder $deliveryOrder): bool
    {
        return $user->can(self::PROOF_PERMISSION);
    }

    public function verifyProofOfDelivery(User $user, DeliveryOrder $deliveryOrder): bool
    {
        return $user->can(self::PROOF_PERMISSION);
    }

    public function viewProofOfDelivery(User $user, DeliveryOrder $deliveryOrder): bool
    {
        return $user->can(self::PROOF_PERMISSION);
    }

    private function handlesDelivery(User $user): bool
    {
        return $user->can(self::DISPATCH_PERMISSION) || $user->can(self::PROOF_PERMISSION);
    }
}
