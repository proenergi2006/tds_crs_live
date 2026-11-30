<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customer.viewAny') || $user->can('customer.viewOwn');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->can('customer.viewAny')
            || ($user->can('customer.viewOwn') && $customer->id_user === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->can('customer.manage');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can('customer.manage')
            && ($customer->id_user === $user->id || $user->can('customer.viewAny'));
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->update($user, $customer);
    }
}
