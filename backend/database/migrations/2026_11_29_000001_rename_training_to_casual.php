<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('categories') || !Schema::hasTable('products')) {
            return;
        }

        $category = DB::table('categories')->where('slug', 'sepatu-training')->first();

        if ($category) {
            DB::table('categories')
                ->where('id', $category->id)
                ->update([
                    'name' => 'Sepatu Casual',
                    'slug' => 'sepatu-casual',
                    'image_url' => 'https://placehold.co/600x400/7c3aed/ffffff.png?text=Sepatu+Casual',
                ]);
        }

        $casual = DB::table('categories')->where('slug', 'sepatu-casual')->first();
        if ($casual) {
            DB::table('products')
                ->where('category_id', $category?->id ?? $casual->id)
                ->get()
                ->each(function ($product) use ($casual) {
                    $updates = ['category_id' => $casual->id];
                    if ($product->name === 'Nike Metcon 9') {
                        $updates['name'] = 'Nike Air Force 1 07';
                        $updates['slug'] = 'nike-air-force-1-07';
                    } elseif ($product->name === 'Adidas Dropset 3 Trainer') {
                        $updates['name'] = 'Adidas Campus 00s';
                        $updates['slug'] = 'adidas-campus-00s';
                    } elseif ($product->name === 'Puma Fuse 3.0 Training') {
                        $updates['name'] = 'Puma Caven 2.0';
                        $updates['slug'] = 'puma-caven-20';
                    }
                    DB::table('products')->where('id', $product->id)->update($updates);
                });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('categories') || !Schema::hasTable('products')) {
            return;
        }

        $category = DB::table('categories')->where('slug', 'sepatu-casual')->first();
        if (!$category) {
            return;
        }

        DB::table('categories')->where('id', $category->id)->update([
            'name' => 'Sepatu Training',
            'slug' => 'sepatu-training',
            'image_url' => 'https://placehold.co/600x400/7c3aed/ffffff.png?text=Sepatu+Training',
        ]);
    }
};
