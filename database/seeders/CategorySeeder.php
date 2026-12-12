<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Beverages',
            'Snacks',
            'Canned Goods',
            'Rice and Grains',
            'Instant Noodles',
            'Household Supplies',
            'Personal Care',
            'Condiments',
            'Other Products',
        ];

        foreach ($names as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
