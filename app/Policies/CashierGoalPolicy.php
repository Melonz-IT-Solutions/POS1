<?php

namespace App\Policies;

use App\Models\CashierGoal;
use App\Models\User;

class CashierGoalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Administrator', 'Manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Administrator', 'Manager']);
    }
}
