<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $beverages = Category::where('slug', 'beverages')->first();
        $food      = Category::where('slug', 'food')->first();
        $snacks    = Category::where('slug', 'snacks')->first();
        $dairy     = Category::where('slug', 'dairy')->first();

        $products = [
            // Beverages
            [
                'category_id'   => $beverages?->id,
                'name'          => 'Coca-Cola 1.5L',
                'sku'           => 'BEV-001',
                'barcode'       => '4800888000003',
                'unit_of_measure' => 'bottle',
                'cost_price'    => 4500,   // ₱45.00
                'selling_price' => 6500,   // ₱65.00
                'stock_quantity' => 50,
                'minimum_stock' => 10,
            ],
            // Food
            [
                'category_id'   => $food?->id,
                'name'          => 'Lucky Me Noodles',
                'sku'           => 'FOD-002',
                'barcode'       => '4800888000041',
                'unit_of_measure' => 'pack',
                'cost_price'    => 800,
                'selling_price' => 1500,
                'stock_quantity' => 150,
                'minimum_stock' => 30,
                'vat_type'      => 'vat_exempt',
            ],
            // Snacks
            [
                'category_id'   => $snacks?->id,
                'name'          => 'Nova 78g',
                'sku'           => 'SNK-002',
                'barcode'       => '4800888000065',
                'unit_of_measure' => 'bag',
                'cost_price'    => 2500,
                'selling_price' => 4000,
                'stock_quantity' => 90,
                'minimum_stock' => 20,
            ],
            // Dairy
            [
                'category_id'   => $dairy?->id,
                'name'          => 'Bear Brand 300ml',
                'sku'           => 'DAI-001',
                'barcode'       => '4800888000072',
                'unit_of_measure' => 'can',
                'cost_price'    => 3200,
                'selling_price' => 4500,
                'stock_quantity' => 40,
                'minimum_stock' => 10,
                'vat_type'      => 'vat_exempt',
            ],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(
                ['sku' => $product['sku']],
                array_merge(['is_active' => true, 'vat_type' => 'vatable'], $product)
            );
        }
    }
}
