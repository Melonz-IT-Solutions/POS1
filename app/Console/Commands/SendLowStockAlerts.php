<?php

namespace App\Console\Commands;

use App\Mail\LowStockAlertMail;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Emails low-stock alerts to tenants that have opted in.
 * A product is considered low-stock when stock_quantity <= minimum_stock
 * and minimum_stock > 0 (the existing lowStock() scope).
 *
 * Scheduled daily at 07:00 (see routes/console.php).
 */
class SendLowStockAlerts extends Command
{
    protected $signature   = 'app:low-stock-alerts';
    protected $description = 'Send low-stock alert emails to tenants that have opted in';

    public function handle(TenantContext $tenantContext): int
    {
        $sent = 0;

        $tenants = Tenant::where('status', 'active')->get();

        foreach ($tenants as $tenant) {
            $tenantContext->set($tenant);

            if (! Setting::get('low_stock_alerts_enabled', false)) {
                continue;
            }

            $products = Product::active()->lowStock()->get([
                'id', 'name', 'sku', 'stock_quantity', 'minimum_stock',
            ]);

            if ($products->isEmpty()) {
                continue;
            }

            // Resolve recipient — custom address or fall back to owner email
            $recipient = Setting::get('low_stock_alert_email');
            if (! $recipient) {
                $recipient = User::allTenants()
                    ->where('id', $tenant->owner_user_id)
                    ->value('email');
            }

            if (! $recipient) {
                continue;
            }

            Mail::to($recipient)->queue(new LowStockAlertMail($tenant, $products));
            $sent++;

            $this->line("  ✓ Sent to {$recipient} ({$products->count()} products) for {$tenant->name}");
        }

        $this->info("Low-stock alerts sent: {$sent}");

        return self::SUCCESS;
    }
}
