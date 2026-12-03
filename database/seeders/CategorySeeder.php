<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Beverages',      'sort_order' => 1, 'is_predefined' => true],
            ['name' => 'Food',           'sort_order' => 2, 'is_predefined' => true],
            ['name' => 'Personal Care',  'sort_order' => 3, 'is_predefined' => true],
            ['name' => 'Household',      'sort_order' => 4, 'is_predefined' => true],
            ['name' => 'Snacks',         'sort_order' => 5, 'is_predefined' => true],
            ['name' => 'Dairy',          'sort_order' => 6, 'is_predefined' => true],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($cat['name'])],
                array_merge($cat, ['is_active' => true])
            );
        }
    }
}
