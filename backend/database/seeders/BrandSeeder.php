<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            'Nike',
            'Adidas',
            'Puma',
            'Specs',
            'Ortuseight',
            'Mizuno',
            'Under Armour',
            'Asics',
            'New Balance',
        ];

        foreach ($brands as $name) {
            Brand::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'logo_url' => 'https://placehold.co/200x200/0f172a/ffffff.png?text='.urlencode($name),
                ]
            );
        }
    }
}
