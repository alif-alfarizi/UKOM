<?php

namespace Database\Seeders;

use App\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            [
                'courier' => 'JNE',
                'service' => 'Regular',
                'base_cost' => 15000,
                'cost_per_kg' => 10000,
                'etd_days' => '1-2 Hari Kerja',
                'is_active' => true,
            ],
            [
                'courier' => 'J&T',
                'service' => 'Express',
                'base_cost' => 18000,
                'cost_per_kg' => 11000,
                'etd_days' => '1-3 Hari Kerja',
                'is_active' => true,
            ],
            [
                'courier' => 'SiCepat',
                'service' => 'BEST',
                'base_cost' => 22000,
                'cost_per_kg' => 12000,
                'etd_days' => 'Besok Sampai',
                'is_active' => true,
            ],
            [
                'courier' => 'GrabExpress',
                'service' => 'Instant',
                'base_cost' => 30000,
                'cost_per_kg' => 15000,
                'etd_days' => '3 Jam Tiba',
                'is_active' => true,
            ],
        ];

        foreach ($rates as $r) {
            ShippingRate::updateOrCreate(
                ['courier' => $r['courier'], 'service' => $r['service']],
                $r
            );
        }
    }
}
