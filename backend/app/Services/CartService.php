<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * Format response keranjang belanja lengkap dengan subtotal dan berat
     */
    public function getCart(int $userId): array
    {
        $items = CartItem::with(['product', 'variant'])
            ->where('user_id', $userId)
            ->get();

        $formatted = $items->map(function ($item) {
            $product = $item->product;
            $variant = $item->variant;

            $price = $variant && $variant->price_override
                ? (int) $variant->price_override
                : (int) ($product->sale_price ?: $product->price);

            $quantity = (int) $item->quantity;
            $stock = $variant ? (int) $variant->stock : (int) ($product->stock ?? 0);
            $weight = (int) ($product->weight_gram ?? 500);

            return [
                'id'                 => $item->id,
                'cart_id'            => $item->cart_id,
                'product_id'         => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'name'               => $product->name ?? 'Produk',
                'brand'              => $product->brand ?? '',
                'image_url'          => $product->image_url ?? null,
                'size'               => $item->size ?? ($variant->size ?? null),
                'color'              => $item->color ?? ($variant->color ?? $product->colors),
                'price'              => $price,
                'quantity'           => $quantity,
                'subtotal'           => $price * $quantity,
                'stock'              => $stock,
                'weight_gram'        => $weight,
            ];
        })->values();

        $subtotal = $formatted->sum('subtotal');
        $count = $formatted->sum('quantity');
        $totalWeight = $formatted->sum(fn($i) => $i['weight_gram'] * $i['quantity']);

        return [
            'data'              => $formatted,
            'subtotal'          => (int) $subtotal,
            'count'             => (int) $count,
            'total_weight_gram' => (int) $totalWeight,
        ];
    }

    /**
     * Tambahkan barang ke keranjang
     */
    public function addItem(int $userId, int $productId, int $quantity, ?string $size = null, ?string $color = null, ?int $variantId = null): array
    {
        $product = Product::findOrFail($productId);

        // Jika variantId disediakan atau dicari via size & color
        $variant = null;
        if ($variantId) {
            $variant = ProductVariant::find($variantId);
        } elseif ($size || $color) {
            $q = ProductVariant::where('product_id', $productId);
            if ($size) $q->where('size', $size);
            if ($color) $q->where('color', $color);
            $variant = $q->first();
        }

        $availableStock = $variant ? $variant->stock : $product->stock;
        if ($availableStock < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => ["Stok tidak mencukupi. Sisa stok: {$availableStock}."],
            ]);
        }

        $query = CartItem::where('user_id', $userId)
            ->where('product_id', $productId);

        if ($variant) {
            $query->where('product_variant_id', $variant->id);
        } else {
            $query->where('size', $size);
        }

        $existing = $query->first();

        if ($existing) {
            $newQuantity = $existing->quantity + $quantity;
            if ($newQuantity > $availableStock) {
                throw ValidationException::withMessages([
                    'quantity' => ["Jumlah di keranjang melebihi stok yang tersedia (Maksimal: {$availableStock})."],
                ]);
            }
            $existing->quantity = $newQuantity;
            $existing->save();
        } else {
            CartItem::create([
                'user_id'            => $userId,
                'product_id'         => $productId,
                'product_variant_id' => $variant ? $variant->id : null,
                'size'               => $size ?? ($variant->size ?? null),
                'color'              => $color ?? ($variant->color ?? null),
                'quantity'           => $quantity,
            ]);
        }

        return $this->getCart($userId);
    }

    /**
     * Perbarui kuantitas item keranjang
     */
    public function updateQuantity(int $userId, int $cartItemId, int $quantity): array
    {
        $cartItem = CartItem::with(['product', 'variant'])
            ->where('user_id', $userId)
            ->where('id', $cartItemId)
            ->first();

        if (!$cartItem) {
            return $this->getCart($userId);
        }

        if ($quantity <= 0) {
            $cartItem->delete();
            return $this->getCart($userId);
        }

        $availableStock = $cartItem->variant
            ? $cartItem->variant->stock
            : ($cartItem->product->stock ?? 0);

        if ($quantity > $availableStock) {
            throw ValidationException::withMessages([
                'quantity' => ["Kuantitas melebihi stok tersedia ({$availableStock})."],
            ]);
        }

        $cartItem->quantity = $quantity;
        $cartItem->save();

        return $this->getCart($userId);
    }

    /**
     * Hapus satu item dari keranjang
     */
    public function removeItem(int $userId, int $cartItemId): array
    {
        CartItem::where('user_id', $userId)->where('id', $cartItemId)->delete();
        return $this->getCart($userId);
    }

    /**
     * Kosongkan keranjang belanja pengguna
     */
    public function clearCart(int $userId): void
    {
        CartItem::where('user_id', $userId)->delete();
    }
}
