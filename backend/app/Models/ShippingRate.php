<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'courier',
        'service',
        'base_cost',
        'cost_per_kg',
        'etd_days',
        'is_active',
    ];

    protected $casts = [
        'base_cost'   => 'integer',
        'cost_per_kg' => 'integer',
        'is_active'   => 'boolean',
    ];

    public function calculateCost(int $weightGram): int
    {
        $weightKg = (int) ceil(max(1, $weightGram) / 1000);
        return (int) ($this->base_cost + (($weightKg - 1) * $this->cost_per_kg));
    }
}
