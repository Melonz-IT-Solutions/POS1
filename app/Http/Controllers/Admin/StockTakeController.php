<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTake;
use App\Models\StockTakeItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockTakeController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', StockTake::class);

        $stockTakes = StockTake::with(['openedBy', 'closedBy'])
            ->latest()
            ->paginate(20);

        return Inertia::render('inventory/StockTakes', ['stockTakes' => $stockTakes]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', StockTake::class);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reference = 'ST-' . now()->format('Ymd') . '-' . str_pad(
            StockTake::withoutGlobalScopes()->count() + 1,
            4, '0', STR_PAD_LEFT
        );

        $stockTake = StockTake::create([
            'reference' => $reference,
            'status'    => 'open',
            'notes'     => $validated['notes'] ?? null,
            'opened_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.stock-takes.show', $stockTake);
    }

    public function show(StockTake $stockTake): Response
    {
        $this->authorize('view', $stockTake);

        $stockTake->load(['openedBy', 'closedBy', 'items.product']);

        $products = Product::active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'stock_quantity']);

        return Inertia::render('inventory/StockTakeShow', [
            'stockTake' => $stockTake,
            'products'  => $products,
        ]);
    }

    public function upsertItem(Request $request, StockTake $stockTake): JsonResponse
    {
        $this->authorize('update', $stockTake);

        if (! $stockTake->isOpen()) {
            return response()->json(['message' => 'Stock take is already closed.'], 422);
        }

        $validated = $request->validate([
            'product_id'       => ['required', 'integer', 'exists:products,id'],
            'counted_quantity' => ['required', 'integer', 'min:0'],
        ]);

        $product = Product::findOrFail($validated['product_id']);

        $item = StockTakeItem::updateOrCreate(
            ['stock_take_id' => $stockTake->id, 'product_id' => $validated['product_id']],
            [
                'expected_quantity' => $product->stock_quantity,
                'counted_quantity'  => $validated['counted_quantity'],
            ]
        );

        return response()->json(['item' => $item->load('product')]);
    }

    public function close(Request $request, StockTake $stockTake): JsonResponse
    {
        $this->authorize('update', $stockTake);

        if (! $stockTake->isOpen()) {
            return response()->json(['message' => 'Stock take is already closed.'], 422);
        }

        $stockTake->load('items.product');

        // Apply variances as stock adjustments
        foreach ($stockTake->items as $item) {
            if ($item->variance !== 0) {
                $item->product->increment('stock_quantity', $item->variance);

                StockMovement::create([
                    'product_id'      => $item->product_id,
                    'type'            => 'manual_adjustment',
                    'quantity'        => $item->variance,
                    'quantity_before' => $item->expected_quantity,
                    'quantity_after'  => $item->counted_quantity,
                    'reason'          => "Stock take {$stockTake->reference}",
                    'user_id'         => $request->user()->id,
                ]);
            }
        }

        $stockTake->update([
            'status'    => 'closed',
            'closed_by' => $request->user()->id,
            'closed_at' => now(),
        ]);

        return response()->json(['message' => 'Stock take closed successfully.', 'stockTake' => $stockTake->fresh()]);
    }
}
