<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);
        $price = fake()->numberBetween(15, 200) * 10000;
        $hasDiscount = fake()->boolean(40);
        $discountPrice = $hasDiscount ? (int) ($price * 0.85) : null;

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'sku' => 'SKU-' . strtoupper(Str::random(8)),
            'brand' => fake()->company(),
            'price' => $price,
            'sale_price' => $discountPrice,
            'discount_price' => $discountPrice,
            'discount_percent' => $hasDiscount ? 15 : 0,
            'image_url' => 'https://placehold.co/600x600/10b981/ffffff?text=' . urlencode($name),
            'rating' => fake()->randomFloat(1, 4, 5),
            'rating_avg' => fake()->randomFloat(2, 4, 5),
            'rating_count' => fake()->numberBetween(5, 100),
            'review_count' => fake()->numberBetween(5, 50),
            'sold_count' => fake()->numberBetween(10, 500),
            'is_new' => fake()->boolean(30),
            'is_featured' => fake()->boolean(20),
            'is_active' => true,
            'sizes' => ['39', '40', '41', '42', '43'],
            'stock' => fake()->numberBetween(10, 100),
            'field_type' => 'Standar',
            'colors' => 'Hitam / Putih',
            'description' => fake()->paragraph(),
            'material' => 'Material berkualitas tinggi',
            'technology' => 'SpeedTech Cushioning',
            'weight' => 300,
            'weight_gram' => 300,
            'gender' => 'unisex',
        ];
    }
}
