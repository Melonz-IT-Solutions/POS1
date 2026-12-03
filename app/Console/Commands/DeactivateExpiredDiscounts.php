<?php

namespace App\Console\Commands;

use App\Models\Discount;
use Illuminate\Console\Command;

class DeactivateExpiredDiscounts extends Command
{
    protected $signature   = 'app:deactivate-expired-discounts';
    protected $description = 'Deactivate discounts whose end_at has passed';

    public function handle(): void
    {
        $count = Discount::allTenants()
            ->where('is_active', true)
            ->whereNotNull('end_at')
            ->where('end_at', '<', now())
            ->update(['is_active' => false]);

        $this->info("Deactivated {$count} expired discount(s).");
    }
}
