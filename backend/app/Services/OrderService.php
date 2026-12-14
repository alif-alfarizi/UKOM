<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private ShippingService $shippingService
    ) {}

    /**
     * Buat pesanan baru dengan transaksi DB dan lockForUpdate untuk mencegah race condition.
     * Semua harga, subtotal, dan ongkos kirim dihitung di backend dari database.
     */
    public function createOrder(User $user, array $validated): Order
    {
        return DB::transaction(function () use ($user, $validated) {
            $orderItemsData = [];
            $subtotal = 0;
            $totalWeightGram = 0;

            if (!empty($validated['direct_item'])) {
                // Checkout Beli Langsung
                $directItem = $validated['direct_item'];
                $product = Product::lockForUpdate()->findOrFail($directItem['product_id']);
                $qty = (int) $directItem['quantity'];

                $variant = null;
                if (!empty($directItem['product_variant_id'])) {
                    $variant = ProductVariant::lockForUpdate()->find($directItem['product_variant_id']);
                } elseif (!empty($directItem['size']) || !empty($directItem['color'])) {
                    $vq = ProductVariant::lockForUpdate()->where('product_id', $product->id);
                    if (!empty($directItem['size'])) $vq->where('size', $directItem['size']);
                    if (!empty($directItem['color'])) $vq->where('color', $directItem['color']);
                    $variant = $vq->first();
                }

                $availableStock = $variant ? $variant->stock : $product->stock;
                if ($availableStock < $qty) {
                    throw ValidationException::withMessages([
                        'stock' => ["Stok untuk produk '{$product->name}' tidak mencukupi (Tersedia: {$availableStock})."],
                    ]);
                }

                $price = $variant && $variant->price_override
                    ? (int) $variant->price_override
                    : (int) ($product->sale_price ?: $product->price);

                $itemSubtotal = $price * $qty;
                $subtotal += $itemSubtotal;
                $totalWeightGram += ($product->weight_gram ?: 500) * $qty;

                $orderItemsData[] = [
                    'product'            => $product,
                    'variant'            => $variant,
                    'product_id'         => $product->id,
                    'product_variant_id' => $variant ? $variant->id : null,
                    'product_name'       => $product->name,
                    'image_url'          => $product->image_url,
                    'size'               => $directItem['size'] ?? ($variant->size ?? null),
                    'color'              => $directItem['color'] ?? ($variant->color ?? $product->colors),
                    'price'              => $price,
                    'quantity'           => $qty,
                    'subtotal'           => $itemSubtotal,
                ];
            } else {
                // Checkout dari Keranjang Belanja User
                $cartItems = CartItem::where('user_id', $user->id)->get();
                if ($cartItems->isEmpty()) {
                    throw ValidationException::withMessages([
                        'cart' => ['Keranjang belanja Anda kosong.'],
                    ]);
                }

                foreach ($cartItems as $ci) {
                    $product = Product::lockForUpdate()->find($ci->product_id);
                    if (!$product) continue;

                    $variant = null;
                    if ($ci->product_variant_id) {
                        $variant = ProductVariant::lockForUpdate()->find($ci->product_variant_id);
                    }

                    $availableStock = $variant ? $variant->stock : $product->stock;
                    if ($availableStock < $ci->quantity) {
                        throw ValidationException::withMessages([
                            'stock' => ["Stok untuk produk '{$product->name}' tidak mencukupi (Tersedia: {$availableStock})."],
                        ]);
                    }

                    $price = $variant && $variant->price_override
                        ? (int) $variant->price_override
                        : (int) ($product->sale_price ?: $product->price);

                    $itemSubtotal = $price * (int) $ci->quantity;
                    $subtotal += $itemSubtotal;
                    $totalWeightGram += ($product->weight_gram ?: 500) * $ci->quantity;

                    $orderItemsData[] = [
                        'product'            => $product,
                        'variant'            => $variant,
                        'product_id'         => $product->id,
                        'product_variant_id' => $variant ? $variant->id : null,
                        'product_name'       => $product->name,
                        'image_url'          => $product->image_url,
                        'size'               => $ci->size,
                        'color'              => $ci->color ?? $product->colors,
                        'price'              => $price,
                        'quantity'           => $ci->quantity,
                        'subtotal'           => $itemSubtotal,
                    ];
                }
            }

            // Hitung ongkir secara otoritatif dari database berdasarkan nama kurir & berat total
            $courierName = $validated['courier'] ?? 'JNE Regular';
            $shippingCost = $this->shippingService->resolveCostByCourierName(
                $courierName,
                max(500, $totalWeightGram)
            );

            $total = $subtotal + $shippingCost;
            $orderNumber = Order::generateOrderNumber();
            $method = strtolower($validated['payment_method'] ?? 'online');
            $isCod = $method === 'cod';

            $order = Order::create([
                'user_id'          => $user->id,
                'order_number'     => $orderNumber,
                'status'           => $isCod ? Order::STATUS_PROCESSING : Order::STATUS_PENDING,
                'payment_method'   => $method,
                'payment_status'   => $isCod ? PaymentStatus::MENUNGGU_COD : PaymentStatus::MENUNGGU_PEMBAYARAN,
                'subtotal'         => $subtotal,
                'shipping_cost'    => $shippingCost,
                'total'            => $total,
                'courier'          => $courierName,
                'tracking_number'  => null,
                'shipping_name'    => $validated['shipping_name'],
                'shipping_phone'   => $validated['phone'],
                'shipping_address' => $validated['address'],
                'shipping_city'    => $validated['city'],
                'shipping_province'=> $validated['province'] ?? '',
                'shipping_postal'  => $validated['postal_code'] ?? '',
                'notes'            => $validated['notes'] ?? null,
            ]);

            // Simpan Order Items dan kurangi stok di database
            foreach ($orderItemsData as $itemData) {
                OrderItem::create([
                    'order_id'           => $order->id,
                    'product_id'         => $itemData['product_id'],
                    'product_variant_id' => $itemData['product_variant_id'],
                    'product_name'       => $itemData['product_name'],
                    'image_url'          => $itemData['image_url'],
                    'size'               => $itemData['size'],
                    'color'              => $itemData['color'],
                    'price'              => $itemData['price'],
                    'quantity'           => $itemData['quantity'],
                    'subtotal'           => $itemData['subtotal'],
                ]);

                // Kurangi stok produk utama
                $p = $itemData['product'];
                $p->decrement('stock', $itemData['quantity']);
                $p->increment('sold_count', $itemData['quantity']);

                // Kurangi stok varian jika ada
                if (!empty($itemData['variant'])) {
                    $itemData['variant']->decrement('stock', $itemData['quantity']);
                }
            }

            // Kosongkan keranjang belanja pengguna jika checkout dari keranjang
            if (empty($validated['direct_item'])) {
                CartItem::where('user_id', $user->id)->delete();
            }

            $order->load(['items', 'user']);
            return $order;
        });
    }

    /**
     * Batalkan pesanan dan kembalikan stok secara aman
     */
    public function cancelOrder(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order, $user) {
            $lockedOrder = Order::with('items')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->user_id !== $user->id) {
                abort(404, 'Pesanan tidak ditemukan.');
            }

            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                return $lockedOrder;
            }

            if (in_array($lockedOrder->status, [Order::STATUS_SHIPPED, Order::STATUS_DELIVERED])) {
                throw ValidationException::withMessages([
                    'order' => ['Pesanan yang sedang dikirim atau telah tiba tidak dapat dibatalkan.'],
                ]);
            }

            if ($lockedOrder->payment_status === PaymentStatus::LUNAS) {
                throw ValidationException::withMessages([
                    'order' => ['Pesanan yang sudah lunas tidak dapat dibatalkan sebelum proses refund tersedia.'],
                ]);
            }

            $lockedOrder->status = Order::STATUS_CANCELLED;
            $lockedOrder->payment_status = PaymentStatus::DIBATALKAN;
            $lockedOrder->save();

            foreach ($lockedOrder->items as $item) {
                if ($item->product_id) {
                    Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                    Product::where('id', $item->product_id)->decrement('sold_count', $item->quantity);
                }

                if ($item->product_variant_id) {
                    ProductVariant::where('id', $item->product_variant_id)->increment('stock', $item->quantity);
                }
            }

            return $lockedOrder;
        });
    }

    /**
     * Ambil riwayat pesanan pengguna
     */
    public function getUserOrders(User $user, int $perPage = 10, ?string $status = null)
    {
        $query = Order::with('items')
            ->where('user_id', $user->id)
            ->latest();

        if ($status) {
            $query->where('status', $status);
        }

        return $query->paginate($perPage);
    }

    /**
     * Detail pesanan pengguna dengan verifikasi kepemilikan (anti-IDOR)
     */
    public function getUserOrderDetail(User $user, int $orderId): Order
    {
        $order = Order::with(['items', 'paymentLogs'])
            ->where('user_id', $user->id)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            abort(404, 'Pesanan tidak ditemukan.');
        }

        return $order;
    }
}
