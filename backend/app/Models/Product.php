<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'sku',
        'brand',
        'price',
        'sale_price',
        'discount_price',
        'discount_percent',
        'image_url',
        'rating',
        'rating_avg',
        'rating_count',
        'review_count',
        'sold_count',
        'is_new',
        'is_featured',
        'is_active',
        'sizes',
        'stock',
        'field_type',
        'colors',
        'description',
        'material',
        'technology',
        'weight',
        'weight_gram',
        'gender',
        'club_team',
        'season',
        'jersey_material',
    ];

    protected $casts = [
        'price' => 'integer',
        'sale_price' => 'integer',
        'discount_price' => 'integer',
        'discount_percent' => 'integer',
        'rating' => 'float',
        'rating_avg' => 'float',
        'rating_count' => 'integer',
        'review_count' => 'integer',
        'sold_count' => 'integer',
        'is_new' => 'boolean',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'sizes' => 'array',
        'stock' => 'integer',
        'weight' => 'integer',
        'weight_gram' => 'integer',
    ];

    protected $appends = [
        'category',
        'final_price',
    ];

    public function categoryRelation()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brandRelation()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function getCategoryAttribute(): ?array
    {
        $cat = $this->categoryRelation;
        if (!$cat) {
            return null;
        }
        return [
            'id' => $cat->id,
            'name' => $cat->name,
        ];
    }

    public function getImageUrlAttribute($value)
    {
        if (!$value) {
            return null;
        }
        if (request()) {
            $value = preg_replace(
                '#https?://(?:127\.0\.0\.1|localhost|192\.168(?:\.\d{1,3}){2}|10(?:\.\d{1,3}){3}|172\.(?:1[6-9]|2\d|3[01])(?:\.\d{1,3}){2})(?::\d+)?#',
                request()->getSchemeAndHttpHost(),
                $value
            );
        }
        return $value;
    }

    /**
     * Accessor final_price: diskon prioritaskan discount_price atau sale_price, fallback ke price.
     */
    public function getFinalPriceAttribute(): int
    {
        $discount = $this->discount_price ?? $this->sale_price;
        return (int) ($discount ?: $this->price);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
