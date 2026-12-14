<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'user_id',
        'product_id',
        'product_variant_id',
        'size',
        'color',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    protected $appends = [
        'name',
        'brand',
        'image_url',
        'price',
        'subtotal',
        'stock',
    ];

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function getNameAttribute(): string
    {
        return $this->product->name ?? '';
    }

    public function getBrandAttribute(): string
    {
        return $this->product->brand ?? '';
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->product->image_url ?? null;
    }

    public function getPriceAttribute(): int
    {
        if ($this->variant && $this->variant->price_override) {
            return (int) $this->variant->price_override;
        }
        return (int) ($this->product->final_price ?? 0);
    }

    public function getSubtotalAttribute(): int
    {
        return $this->price * (int) $this->quantity;
    }

    public function getStockAttribute(): int
    {
        if ($this->variant) {
            return (int) $this->variant->stock;
        }
        return (int) ($this->product->stock ?? 0);
    }
}
