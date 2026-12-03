<?php

namespace App\Console\Commands;

use App\Mail\DailySalesReportMail;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Sends a daily sales summary email to tenants that have opted in.
 * Scheduled daily at 08:00.
 */
class SendDailySalesReports extends Command
{
    protected $signature   = 'app:daily-sales-reports {--date= : Report date (Y-m-d, default: yesterday)}';
    protected $description = 'Send daily sales summary email to tenants that have opted in';

    public function handle(TenantContext $tenantContext): int
    {
        $reportDate = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : now()->subDay()->startOfDay();

        $dayStart = $reportDate->copy()->startOfDay();
        $dayEnd   = $reportDate->copy()->endOfDay();

        $sent = 0;

        $tenants = Tenant::where('status', 'active')->with('owner')->get();

        foreach ($tenants as $tenant) {
            $tenantContext->set($tenant);

            if (! Setting::get('report_email_enabled', false)) {
                continue;
            }

            $recipient = Setting::get('report_email_address') ?: $tenant->owner?->email;
            if (! $recipient) {
                continue;
            }

            $stats = $this->buildStats($tenant, $dayStart, $dayEnd);

            Mail::to($recipient)->queue(new DailySalesReportMail($tenant, $reportDate, $stats));

            $sent++;
            $this->line("  Queued daily report → {$recipient} ({$tenant->slug})");
        }

        $this->info("Daily sales reports: {$sent} email(s) queued.");

        return self::SUCCESS;
    }

    private function buildStats(Tenant $tenant, Carbon $dayStart, Carbon $dayEnd): array
    {
        $sales = Sale::where('status', 'completed')
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->get(['id', 'total_amount']);

        $revenue      = $sales->sum('total_amount');
        $transactions = $sales->count();

        $saleIds  = $sales->pluck('id');
        $items    = SaleItem::whereIn('sale_id', $saleIds)->get(['sale_id', 'product_name', 'quantity', 'line_total']);
        $itemsSold = (int) $items->sum('quantity');

        // Top 5 products by quantity.
        $topProducts = $items
            ->groupBy('product_name')
            ->map(fn ($rows, $name) => [
                'name'    => $name,
                'qty'     => (int) $rows->sum('quantity'),
                'revenue' => (int) $rows->sum('line_total'),
            ])
            ->sortByDesc('qty')
            ->take(5)
            ->values()
            ->toArray();

        // Payment method breakdown.
        $paymentMethods = [];
        if ($saleIds->isNotEmpty()) {
            $paymentMethods = \App\Models\SalePayment::whereIn('sale_id', $saleIds)
                ->selectRaw('payment_method, COUNT(*) as `count`, SUM(amount) as amount')
                ->groupBy('payment_method')
                ->orderByDesc('amount')
                ->get()
                ->map(fn ($row) => [
                    'method' => $row->payment_method,
                    'count'  => (int) $row->count,
                    'amount' => (int) $row->amount,
                ])
                ->toArray();
        }

        // Compare to same weekday last week.
        $lastWeekStart = $dayStart->copy()->subWeek();
        $lastWeekEnd   = $dayEnd->copy()->subWeek();

        $lastWeekSales = Sale::where('status', 'completed')
            ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
            ->get(['total_amount']);

        $lastWeekRevenue      = $lastWeekSales->sum('total_amount');
        $lastWeekTransactions = $lastWeekSales->count();

        return [
            'revenue'             => (int) $revenue,
            'transactions'        => $transactions,
            'items_sold'          => $itemsSold,
            'top_products'        => $topProducts,
            'payment_methods'     => $paymentMethods,
            'revenue_delta'       => $lastWeekRevenue > 0 || $revenue > 0
                ? (int) ($revenue - $lastWeekRevenue) : null,
            'transactions_delta'  => $lastWeekTransactions > 0 || $transactions > 0
                ? (int) ($transactions - $lastWeekTransactions) : null,
        ];
    }
}
