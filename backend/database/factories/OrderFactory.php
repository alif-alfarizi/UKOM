<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->numberBetween(10, 100) * 10000;
        $shipping = 15000;
        $total = $subtotal + $shipping;

        return [
            'user_id' => User::factory(),
            'order_number' => Order::generateOrderNumber(),
            'status' => Order::STATUS_PENDING,
            'payment_method' => 'online',
            'payment_status' => PaymentStatus::MENUNGGU_PEMBAYARAN,
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'total' => $total,
            'courier' => 'JNE Regular',
            'tracking_number' => null,
            'shipping_name' => fake()->name(),
            'shipping_phone' => '08' . fake()->numerify('##########'),
            'shipping_address' => fake()->streetAddress(),
            'shipping_city' => 'Jakarta Pusat',
            'shipping_province' => 'DKI Jakarta',
            'shipping_postal' => '10110',
            'notes' => null,
        ];
    }
}
