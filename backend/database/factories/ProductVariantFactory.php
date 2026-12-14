<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'size' => fake()->randomElement(['39', '40', '41', '42', '43', 'S', 'M', 'L', 'XL']),
            'color' => fake()->safeColorName(),
            'sku' => 'VAR-' . strtoupper(Str::random(8)),
            'price_override' => null,
            'stock' => fake()->numberBetween(5, 50),
        ];
    }
}
