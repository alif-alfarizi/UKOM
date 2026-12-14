<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        $details = [
            'Nike Air Force 1 07' => [
                'description' => 'Sepatu casual ikonik dengan desain klasik untuk penggunaan sehari-hari.',
                'material' => 'Leather & Synthetic',
                'technology' => 'Air Cushioning',
                'weight_gram' => 350,
                'colors' => 'White / White',
            ],
            'Adidas Campus 00s' => [
                'description' => 'Sepatu casual bergaya retro dengan siluet rendah dan kenyamanan harian.',
                'material' => 'Suede & Textile',
                'technology' => 'Comfort Insole',
                'weight_gram' => 340,
                'colors' => 'Core Black / Grey',
            ],
            'Puma Caven 2.0' => [
                'description' => 'Sepatu casual serbaguna dengan tampilan clean untuk aktivitas sehari-hari.',
                'material' => 'Synthetic Leather',
                'technology' => 'Soft Foam Insole',
                'weight_gram' => 330,
                'colors' => 'White / Black',
            ],
        ];

        foreach ($details as $name => $values) {
            DB::table('products')->where('name', $name)->update($values);
        }
    }

    public function down(): void
    {
        // The category rename migration is responsible for reversing the catalog rename.
    }
};
