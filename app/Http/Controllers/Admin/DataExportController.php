<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataExportController extends Controller
{
    public function index(): Response
    {
        $this->authorize('manage settings');

        return Inertia::render('admin/DataExport');
    }

    public function products(): StreamedResponse
    {
        $this->authorize('manage settings');

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="products-' . now()->format('Ymd') . '.csv"',
        ];

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8 compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID', 'Name', 'SKU', 'Barcode', 'Category',
                'Selling Price (₱)', 'Cost Price (₱)',
                'Stock Qty', 'Min Stock',
                'VAT Type', 'Active', 'Created At',
            ]);

            Product::with('category')
                ->orderBy('name')
                ->chunk(500, function ($products) use ($handle) {
                    foreach ($products as $p) {
                        fputcsv($handle, [
                            $p->id,
                            $p->name,
                            $p->sku,
                            $p->barcode,
                            $p->category?->name,
                            number_format($p->selling_price / 100, 2),
                            number_format($p->cost_price  / 100, 2),
                            $p->stock_quantity,
                            $p->minimum_stock,
                            $p->vat_type?->value ?? $p->vat_type,
                            $p->is_active ? 'Yes' : 'No',
                            $p->created_at?->toDateString(),
                        ]);
                    }
                });

            fclose($handle);
        }, 'products-' . now()->format('Ymd') . '.csv', $headers);
    }

    public function customers(): StreamedResponse
    {
        $this->authorize('manage settings');

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="customers-' . now()->format('Ymd') . '.csv"',
        ];

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID', 'Name', 'Phone', 'Email', 'Address',
                'Discount Rate (bps)', 'Loyalty Points', 'Active', 'Created At',
            ]);

            Customer::withTrashed()
                ->orderBy('name')
                ->chunk(500, function ($customers) use ($handle) {
                    foreach ($customers as $c) {
                        fputcsv($handle, [
                            $c->id,
                            $c->name,
                            $c->phone,
                            $c->email,
                            $c->address,
                            $c->discount_rate,
                            $c->loyalty_points,
                            $c->is_active ? 'Yes' : 'No',
                            $c->created_at?->toDateString(),
                        ]);
                    }
                });

            fclose($handle);
        }, 'customers-' . now()->format('Ymd') . '.csv', $headers);
    }

    public function sales(Request $request): StreamedResponse
    {
        $this->authorize('manage settings');

        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $from = isset($data['date_from']) ? Carbon::parse($data['date_from'])->startOfDay() : null;
        $to   = isset($data['date_to'])   ? Carbon::parse($data['date_to'])->endOfDay()     : null;

        $suffix = ($from && $to)
            ? $from->format('Ymd') . '-' . $to->format('Ymd')
            : now()->format('Ymd');

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"sales-{$suffix}.csv\"",
        ];

        return response()->streamDownload(function () use ($from, $to) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Receipt #', 'Date', 'Status',
                'Customer', 'Cashier',
                'Subtotal (₱)', 'Discount (₱)', 'VAT (₱)', 'Total (₱)',
                'Payment Method(s)',
            ]);

            $query = Sale::with(['customer', 'cashier', 'payments'])
                ->orderBy('created_at');

            if ($from) {
                $query->where('created_at', '>=', $from);
            }
            if ($to) {
                $query->where('created_at', '<=', $to);
            }

            $query->chunk(500, function ($sales) use ($handle) {
                foreach ($sales as $s) {
                    $paymentMethods = $s->payments
                        ->pluck('payment_method')
                        ->unique()
                        ->implode(', ');

                    $discount = $s->subtotal - $s->total_amount + $s->vat_amount;

                    fputcsv($handle, [
                        $s->receipt_number,
                        $s->created_at?->toDateTimeString(),
                        $s->status?->value ?? $s->status,
                        $s->customer?->name,
                        $s->cashier?->name,
                        number_format($s->subtotal     / 100, 2),
                        number_format(max(0, $discount) / 100, 2),
                        number_format($s->vat_amount   / 100, 2),
                        number_format($s->total_amount / 100, 2),
                        $paymentMethods,
                    ]);
                }
            });

            fclose($handle);
        }, "sales-{$suffix}.csv", $headers);
    }
}
