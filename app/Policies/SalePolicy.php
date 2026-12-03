<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view sales', 'view own sales']);
    }

    public function view(User $user, Sale $sale): bool
    {
        if ($user->hasPermissionTo('view sales')) {
            return true;
        }

        // Cashiers can view their own sales
        return $user->hasPermissionTo('view own sales') && $sale->cashier_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create sales');
    }

    public function void(User $user, ?Sale $sale = null): bool
    {
        // Managers / Administrators have the explicit permission
        if ($user->hasPermissionTo('void sales')) {
            return true;
        }

        // Cashiers can always reach the void endpoint; the controller enforces
        // manager-PIN approval when void_requires_manager_pin is enabled.
        return $user->hasRole('Cashier');
    }

    public function refund(User $user, ?Sale $sale = null): bool
    {
        return $user->hasPermissionTo('refund sales');
    }
}
