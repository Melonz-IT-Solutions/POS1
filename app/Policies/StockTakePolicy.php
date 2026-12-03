<?php

namespace App\Policies;

use App\Models\StockTake;
use App\Models\User;

class StockTakePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Administrator', 'Manager']);
    }

    public function view(User $user, StockTake $stockTake): bool
    {
        return $user->hasAnyRole(['Administrator', 'Manager']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Administrator', 'Manager']);
    }

    public function update(User $user, StockTake $stockTake): bool
    {
        return $user->hasAnyRole(['Administrator', 'Manager']);
    }
}
