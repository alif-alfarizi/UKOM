<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan pemanggilan seeder berdasarkan dependensi Foreign Key:
        // 1. UserSeeder (users mandiri)
        // 2. CategorySeeder (categories mandiri)
        // 3. BrandSeeder (brands mandiri)
        // 4. ShippingRateSeeder (shipping_rates mandiri)
        // 5. ProductSeeder (bergantung pada categories & brands)
        // 6. OrderSeeder (bergantung pada users & products, local env only)

        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ShippingRateSeeder::class,
            ProductSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
