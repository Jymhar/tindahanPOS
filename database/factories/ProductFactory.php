<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cost = fake()->randomFloat(2, 2, 80);

        return [
            'category_id' => null,
            'name' => fake()->unique()->words(3, true),
            'barcode' => null,
            'cost_price' => $cost,
            'selling_price' => round($cost * 1.2, 2),
            'stock_quantity' => fake()->numberBetween(20, 100),
            'low_stock_threshold' => 5,
            'unit' => 'piece',
            'description' => null,
            'is_active' => true,
        ];
    }

    public function withBarcode(?string $barcode = null): static
    {
        return $this->state(fn(array $attributes) => [
            'barcode' => $barcode ?? fake()->unique()->ean13(),
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn(array $attributes) => ['stock_quantity' => 0]);
    }

    public function lowStock(): static
    {
        return $this->state(fn(array $attributes) => [
            'stock_quantity' => 3,
            'low_stock_threshold' => 5,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => ['is_active' => false]);
    }
}
