<?php

namespace App\Jobs;

use App\Mail\ShiftClosedReportMail;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendShiftClosedReport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly Shift $shift,
        public readonly int   $tenantId,
    ) {}

    public function handle(TenantContext $tenantContext): void
    {
        $tenantContext->setById($this->tenantId);

        if (! Setting::get('shift_report_email_enabled', false)) {
            return;
        }

        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            return;
        }

        $recipient = Setting::get('shift_report_email_address');
        if (! $recipient) {
            $recipient = User::allTenants()
                ->where('id', $tenant->owner_user_id)
                ->value('email');
        }

        if (! $recipient) {
            return;
        }

        $shift = $this->shift->loadMissing(['cashier', 'sales' => fn ($q) => $q->with('items')->where('status', 'completed'), 'cashMovements']);

        $completedSales = $shift->sales->where('status', 'completed');
        $totalSales     = (int) $completedSales->sum('total_amount');
        $txnCount       = $completedSales->count();
        $itemsSold      = $completedSales->sum(fn ($s) => $s->items->sum('quantity'));

        $cashSales = (int) $shift->sales()
            ->where('status', 'completed')
            ->join('sale_payments', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sale_payments.payment_method', 'cash')
            ->sum('sale_payments.amount');

        $cashIn  = $shift->totalCashIn();
        $cashOut = $shift->totalCashOut();

        $openedAt = $shift->opened_at;
        $closedAt = $shift->closed_at ?? now();
        $minutes  = $openedAt->diffInMinutes($closedAt);
        $hours    = intdiv($minutes, 60);
        $mins     = $minutes % 60;
        $duration = $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";

        $stats = [
            'total_sales'       => $totalSales,
            'transaction_count' => $txnCount,
            'items_sold'        => $itemsSold,
            'opening_float'     => (int) $shift->opening_float,
            'cash_sales'        => $cashSales,
            'cash_in'           => $cashIn,
            'cash_out'          => $cashOut,
            'expected_cash'     => (int) $shift->opening_float + $cashSales + $cashIn - $cashOut,
            'closing_cash'      => (int) $shift->closing_cash,
            'over_short'        => (int) $shift->over_short,
            'duration'          => $duration,
        ];

        Mail::to($recipient)->queue(new ShiftClosedReportMail($tenant, $shift, $stats));
    }
}
