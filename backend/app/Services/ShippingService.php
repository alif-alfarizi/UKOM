<?php

namespace App\Services;

use App\Models\ShippingRate;

class ShippingService
{
    /**
     * Ambil seluruh tarif kurir aktif
     */
    public function getActiveRates()
    {
        return ShippingRate::where('is_active', true)->get()->map(function ($rate) {
            return [
                'id'          => $rate->id,
                'courier'     => $rate->courier,
                'service'     => $rate->service,
                'name'        => "{$rate->courier} {$rate->service}",
                'base_cost'   => (int) $rate->base_cost,
                'cost_per_kg' => (int) $rate->cost_per_kg,
                'etd_days'    => $rate->etd_days,
                'is_active'   => (bool) $rate->is_active,
            ];
        });
    }

    /**
     * Hitung ongkos kirim berdasarkan kurir, servis, dan berat barang
     */
    public function calculate(string $courier, string $service, int $weightGram): array
    {
        $rate = ShippingRate::where('courier', $courier)
            ->where('service', $service)
            ->where('is_active', true)
            ->first();

        if (!$rate) {
            // Coba pencarian fleksibel
            $rate = ShippingRate::where('is_active', true)
                ->where(function ($q) use ($courier, $service) {
                    $q->where('courier', 'like', "%{$courier}%")
                      ->orWhere('service', 'like', "%{$service}%");
                })->first();
        }

        $weightKg = (int) ceil(max(1, $weightGram) / 1000);
        $cost = $rate ? $rate->calculateCost($weightGram) : 15000;

        return [
            'courier'       => $rate ? $rate->courier : $courier,
            'service'       => $rate ? $rate->service : $service,
            'weight_gram'   => $weightGram,
            'weight_kg'     => $weightKg,
            'shipping_cost' => (int) $cost,
            'etd_days'      => $rate ? $rate->etd_days : '2-3 Hari Kerja',
        ];
    }

    /**
     * Dapatkan nominal ongkos kirim berdasarkan string kurir (misal 'JNE Regular') dan berat
     */
    public function resolveCostByCourierName(string $courierName, int $weightGram = 1000): int
    {
        $parts = explode(' ', trim($courierName), 2);
        $courier = $parts[0] ?? 'JNE';
        $service = $parts[1] ?? 'Regular';

        $calc = $this->calculate($courier, $service, $weightGram);
        return $calc['shipping_cost'];
    }
}
