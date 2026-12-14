<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya dijalankan pada environment local / testing
        if (!app()->environment(['local', 'testing'])) {
            return;
        }

        $customers = User::where('role', 'USER')->get();
        if ($customers->isEmpty()) {
            return;
        }

        $products = Product::with('variants')->take(5)->get();
        if ($products->isEmpty()) {
            return;
        }

        $orderTemplates = [
            [
                'status' => Order::STATUS_DELIVERED,
                'payment_method' => 'online',
                'payment_status' => PaymentStatus::LUNAS,
                'paid_at' => now()->subDays(5),
                'shipped_at' => now()->subDays(4),
                'delivered_at' => now()->subDays(2),
                'courier' => 'JNE Regular',
                'shipping_cost' => 15000,
            ],
            [
                'status' => Order::STATUS_PROCESSING,
                'payment_method' => 'online',
                'payment_status' => PaymentStatus::LUNAS,
                'paid_at' => now()->subHours(6),
                'shipped_at' => null,
                'delivered_at' => null,
                'courier' => 'SiCepat BEST',
                'shipping_cost' => 22000,
            ],
            [
                'status' => Order::STATUS_PENDING,
                'payment_method' => 'online',
                'payment_status' => PaymentStatus::MENUNGGU_PEMBAYARAN,
                'paid_at' => null,
                'shipped_at' => null,
                'delivered_at' => null,
                'courier' => 'J&T Express',
                'shipping_cost' => 18000,
            ],
            [
                'status' => Order::STATUS_PROCESSING,
                'payment_method' => 'cod',
                'payment_status' => PaymentStatus::MENUNGGU_COD,
                'paid_at' => null,
                'shipped_at' => null,
                'delivered_at' => null,
                'courier' => 'GrabExpress Instant',
                'shipping_cost' => 30000,
            ],
            [
                'status' => Order::STATUS_CANCELLED,
                'payment_method' => 'online',
                'payment_status' => PaymentStatus::DIBATALKAN,
                'paid_at' => null,
                'shipped_at' => null,
                'delivered_at' => null,
                'courier' => 'JNE Regular',
                'shipping_cost' => 15000,
            ],
        ];

        foreach ($orderTemplates as $idx => $tmpl) {
            $customer = $customers[$idx % $customers->count()];
            $orderNumber = Order::generateOrderNumber();

            // Pilih 1-2 produk contoh
            $itemCount = ($idx % 2) + 1;
            $selectedProducts = $products->slice($idx % 3, $itemCount);

            $subtotal = 0;
            $itemsData = [];

            foreach ($selectedProducts as $prod) {
                $variant = $prod->variants->first();
                $price = $prod->final_price;
                $qty = 1;
                $itemSubtotal = $price * $qty;
                $subtotal += $itemSubtotal;

                $itemsData[] = [
                    'product_id' => $prod->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $prod->name,
                    'image_url' => $prod->image_url,
                    'size' => $variant?->size ?? '42',
                    'color' => $variant?->color ?? 'Standar',
                    'price' => $price,
                    'quantity' => $qty,
                    'subtotal' => $itemSubtotal,
                ];
            }

            $total = $subtotal + $tmpl['shipping_cost'];

            $order = Order::create([
                'user_id' => $customer->id,
                'order_number' => $orderNumber,
                'status' => $tmpl['status'],
                'payment_method' => $tmpl['payment_method'],
                'payment_status' => $tmpl['payment_status'],
                'subtotal' => $subtotal,
                'shipping_cost' => $tmpl['shipping_cost'],
                'total' => $total,
                'courier' => $tmpl['courier'],
                'tracking_number' => $tmpl['shipped_at'] ? 'RESI-' . rand(10000000, 99999999) : null,
                'shipping_name' => $customer->name,
                'shipping_phone' => $customer->phone,
                'shipping_address' => 'Jl. Jendral Sudirman No. ' . ($idx + 10),
                'shipping_city' => 'Jakarta Pusat',
                'shipping_province' => 'DKI Jakarta',
                'shipping_postal' => '10210',
                'notes' => 'Pesanan contoh seeder #' . ($idx + 1),
                'paid_at' => $tmpl['paid_at'],
                'shipped_at' => $tmpl['shipped_at'],
                'delivered_at' => $tmpl['delivered_at'],
            ]);

            foreach ($itemsData as $it) {
                OrderItem::create(array_merge($it, ['order_id' => $order->id]));
            }
        }
    }
}
