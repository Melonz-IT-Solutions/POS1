<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Low Stock Alert</title>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; color: #333; }
  .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
  .header { background: #dc2626; color: #fff; padding: 24px 32px; }
  .header h1 { margin: 0; font-size: 20px; }
  .header p  { margin: 4px 0 0; font-size: 14px; opacity: .85; }
  .body { padding: 24px 32px; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; }
  th { text-align: left; font-size: 12px; text-transform: uppercase; color: #666; border-bottom: 2px solid #e5e7eb; padding: 8px 0; }
  td { padding: 10px 0; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
  .qty-low  { color: #dc2626; font-weight: 700; }
  .qty-zero { color: #7f1d1d; font-weight: 700; }
  .footer { background: #f9fafb; padding: 16px 32px; font-size: 12px; color: #9ca3af; }
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>⚠ Low Stock Alert</h1>
    <p>{{ $tenant->name }} &mdash; {{ now()->format('F j, Y') }}</p>
  </div>

  <div class="body">
    <p>The following {{ $products->count() === 1 ? 'product requires' : $products->count() . ' products require' }} immediate attention:</p>

    <table>
      <thead>
        <tr>
          <th>Product</th>
          <th>SKU</th>
          <th>In Stock</th>
          <th>Min. Stock</th>
        </tr>
      </thead>
      <tbody>
        @foreach($products as $product)
        <tr>
          <td>{{ $product->name }}</td>
          <td style="color:#6b7280;font-size:12px;">{{ $product->sku ?? '—' }}</td>
          <td class="{{ $product->stock_quantity == 0 ? 'qty-zero' : 'qty-low' }}">
            {{ $product->stock_quantity == 0 ? 'OUT OF STOCK' : $product->stock_quantity }}
          </td>
          <td>{{ $product->minimum_stock }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>

    <p style="margin-top:20px;font-size:14px;">
      Please reorder these items or adjust their stock levels in your POS dashboard.
    </p>
  </div>

  <div class="footer">
    You are receiving this alert because low stock notifications are enabled for {{ $tenant->name }}.
    Log in to your dashboard to manage alert settings.
  </div>
</div>
</body>
</html>
