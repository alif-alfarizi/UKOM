<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Sepatu Lari',
                'slug' => 'sepatu-lari',
                'type' => 'shoes',
                'sort_order' => 1,
                'image_url' => 'https://placehold.co/600x400/10b981/ffffff.png?text=Sepatu+Lari',
            ],
            [
                'name' => 'Sepatu Sepak Bola',
                'slug' => 'sepatu-sepak-bola',
                'type' => 'shoes',
                'sort_order' => 2,
                'image_url' => 'https://placehold.co/600x400/14532d/ffffff.png?text=Sepatu+Sepak+Bola',
            ],
            [
                'name' => 'Sepatu Futsal',
                'slug' => 'sepatu-futsal',
                'type' => 'shoes',
                'sort_order' => 3,
                'image_url' => 'https://placehold.co/600x400/0ea5e9/ffffff.png?text=Sepatu+Futsal',
            ],
            [
                'name' => 'Sepatu Basket',
                'slug' => 'sepatu-basket',
                'type' => 'shoes',
                'sort_order' => 4,
                'image_url' => 'https://placehold.co/600x400/f59e0b/ffffff.png?text=Sepatu+Basket',
            ],
            [
                'name' => 'Sepatu Casual',
                'slug' => 'sepatu-casual',
                'type' => 'shoes',
                'sort_order' => 5,
                'image_url' => 'https://placehold.co/600x400/7c3aed/ffffff.png?text=Sepatu+Casual',
            ],
            [
                'name' => 'Jersey & Pakaian',
                'slug' => 'jersey-dan-pakaian',
                'type' => 'jersey',
                'sort_order' => 4,
                'image_url' => 'https://placehold.co/600x400/8b5cf6/ffffff.png?text=Jersey+Pakaian',
            ],
            [
                'name' => 'Tas & Aksesoris',
                'slug' => 'tas-dan-aksesoris',
                'type' => 'accessories',
                'sort_order' => 5,
                'image_url' => 'https://placehold.co/600x400/ec4899/ffffff.png?text=Tas+Aksesoris',
            ],
            [
                'name' => 'Perlengkapan Gym',
                'slug' => 'perlengkapan-gym',
                'type' => 'equipment',
                'sort_order' => 6,
                'image_url' => 'https://placehold.co/600x400/64748b/ffffff.png?text=Gym+Fitness',
            ],
            [
                'name' => 'Bola & Raket',
                'slug' => 'bola-dan-raket',
                'type' => 'equipment',
                'sort_order' => 7,
                'image_url' => 'https://placehold.co/600x400/ef4444/ffffff.png?text=Bola+Raket',
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'type' => $cat['type'],
                    'sort_order' => $cat['sort_order'],
                    'image_url' => $cat['image_url'],
                    'is_active' => true,
                ]
            );
        }
    }
}
