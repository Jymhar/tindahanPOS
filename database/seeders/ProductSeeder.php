<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Sample sari-sari store products. Prices are only examples for testing.
     * Barcodes starting with 200 are "in-store" codes that never match a real
     * commercial product, so they are safe sample data.
     */
    public function run(): void
    {
        // [category, name, cost, selling price, stock, low-stock alert, unit]
        $items = [
            ['Beverages', 'Cola Mismo 290ml', 12.00, 15.00, 24, 6, 'bottle'],
            ['Beverages', 'Lemon-Lime Soda Mismo 290ml', 12.00, 15.00, 18, 6, 'bottle'],
            ['Beverages', 'Orange Soda Mismo 290ml', 12.00, 15.00, 3, 6, 'bottle'],
            ['Beverages', 'Bottled Water 500ml', 8.00, 15.00, 30, 10, 'bottle'],
            ['Beverages', 'Instant Coffee 3-in-1 Sachet', 6.50, 8.00, 60, 20, 'sachet'],
            ['Beverages', 'Chocolate Drink Powder Sachet', 7.00, 9.00, 0, 15, 'sachet'],

            ['Snacks', 'Corn Chips Cheese 40g', 14.00, 18.00, 12, 5, 'pack'],
            ['Snacks', 'Potato Chips BBQ 40g', 14.00, 18.00, 10, 5, 'pack'],
            ['Snacks', 'Peanut Crackers 27g', 7.50, 10.00, 20, 8, 'pack'],
            ['Snacks', 'Cracker Biscuits Single Pack', 6.00, 8.00, 35, 10, 'pack'],
            ['Snacks', 'Chocolate Peanut Candy', 1.50, 2.00, 100, 30, 'piece'],
            ['Snacks', 'Lollipop Candy', 0.60, 1.00, 80, 20, 'piece'],

            ['Canned Goods', 'Sardines in Tomato Sauce 155g', 18.00, 22.00, 24, 8, 'can'],
            ['Canned Goods', 'Corned Beef 150g', 38.00, 45.00, 10, 4, 'can'],
            ['Canned Goods', 'Luncheon Meat 150g', 22.00, 27.00, 2, 4, 'can'],

            ['Rice and Grains', 'Well-Milled Rice 1kg Pack', 48.00, 55.00, 25, 10, 'pack'],
            ['Rice and Grains', 'Mung Beans 250g Pack', 22.00, 28.00, 8, 3, 'pack'],

            ['Instant Noodles', 'Pancit Canton Original 60g', 11.00, 15.00, 48, 12, 'pack'],
            ['Instant Noodles', 'Pancit Canton Chili-Mansi 60g', 11.00, 15.00, 36, 12, 'pack'],
            ['Instant Noodles', 'Instant Beef Noodles 55g', 8.50, 12.00, 40, 12, 'pack'],
            ['Instant Noodles', 'Cup Noodles Seafood', 22.00, 28.00, 12, 4, 'cup'],

            ['Household Supplies', 'Laundry Powder Sachet 66g', 8.50, 11.00, 40, 12, 'sachet'],
            ['Household Supplies', 'Dishwashing Liquid Sachet', 3.50, 5.00, 50, 15, 'sachet'],
            ['Household Supplies', 'Safety Matches', 3.00, 5.00, 30, 10, 'box'],
            ['Household Supplies', 'Mosquito Coil', 4.00, 6.00, 20, 8, 'piece'],

            ['Personal Care', 'Bath Soap 60g', 22.00, 28.00, 14, 5, 'bar'],
            ['Personal Care', 'Toothpaste 25g', 16.00, 20.00, 12, 5, 'tube'],
            ['Personal Care', 'Shampoo Sachet', 5.50, 7.00, 80, 25, 'sachet'],
            ['Personal Care', 'Sanitary Napkin Regular', 14.00, 18.00, 10, 4, 'pack'],

            ['Condiments', 'Soy Sauce 200ml', 13.00, 17.00, 15, 5, 'bottle'],
            ['Condiments', 'Vinegar 200ml', 11.00, 15.00, 15, 5, 'bottle'],
            ['Condiments', 'Iodized Salt 250g', 8.00, 12.00, 20, 6, 'pack'],
            ['Condiments', 'Seasoning Granules Sachet 8g', 5.00, 6.00, 45, 15, 'sachet'],

            ['Other Products', 'Egg', 8.50, 10.00, 30, 12, 'piece'],
            ['Other Products', 'Candle Small', 6.00, 10.00, 15, 5, 'piece'],
        ];

        $categoryIds = Category::pluck('id', 'name');

        foreach ($items as $index => [$category, $name, $cost, $price, $stock, $alert, $unit]) {
            // Every second product gets a sample barcode; the rest have none.
            $barcode = $index % 2 === 0
                ? $this->ean13('200000000'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT))
                : null;

            // firstOrCreate: never overwrites products you have already edited.
            Product::firstOrCreate(
                ['name' => $name],
                [
                    'category_id' => $categoryIds[$category] ?? null,
                    'barcode' => $barcode,
                    'cost_price' => $cost,
                    'selling_price' => $price,
                    'stock_quantity' => $stock,
                    'low_stock_threshold' => $alert,
                    'unit' => $unit,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Add the EAN-13 check digit to the first 12 digits.
     */
    private function ean13(string $first12): string
    {
        $sum = 0;

        foreach (str_split($first12) as $position => $digit) {
            $sum += (int) $digit * ($position % 2 === 0 ? 1 : 3);
        }

        return $first12.((10 - ($sum % 10)) % 10);
    }
}
