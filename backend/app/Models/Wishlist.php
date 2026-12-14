<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wishlist extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function toResponseArray(): array
    {
        $p = $this->product;
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'name' => $p ? $p->name : null,
            'brand' => $p ? $p->brand : null,
            'price' => $p ? (int) $p->price : 0,
            'sale_price' => ($p && $p->sale_price) ? (int) $p->sale_price : null,
            'image_url' => $p ? $p->image_url : null,
            'rating' => $p ? (float) $p->rating : 0.0,
            'category' => ($p && $p->categoryRelation) ? $p->categoryRelation->name : null,
            'sizes' => ($p && $p->sizes) ? $p->sizes : [],
        ];
    }
}
