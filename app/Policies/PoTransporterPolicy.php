<?php

namespace App\Policies;

use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\PoTransporter;
use App\Models\User;

class PoTransporterPolicy
{
    private const VIEW_PERMISSION = 'po-transporter.view';

    private const MANAGE_PERMISSION = 'po-transporter.manage';

    public function viewAny(User $user): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }

    public function manageQueue(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function view(User $user, PoTransporter $poTransporter): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }

    public function create(User $user, DeliveryPlan $deliveryPlan): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function update(User $user, PoTransporter $poTransporter): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function delete(User $user, PoTransporter $poTransporter): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function issue(User $user, PoTransporter $poTransporter): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function cancel(User $user, PoTransporter $poTransporter): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function updateDeliveryOrderSchedule(User $user, PoTransporter $poTransporter): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function updateTransportDetails(User $user, DeliveryOrder $deliveryOrder): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }
}
