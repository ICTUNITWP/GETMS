<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CostCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Resource Person Fees',
            'Refreshments',
            'Meals',
            'Training Materials',
            'Venue Charges',
            'Transport',
            'Equipment',
            'Other Expenses',
        ];

        foreach ($categories as $category) {

            DB::table('cost_categories')->insertOrIgnore([
                'name' => $category,
                'is_custom' => false,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}