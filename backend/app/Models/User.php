<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'avatar',
        'avatar_url',
        'google_id',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    protected $appends = [
        'orders_count',
        'wishlist_count',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function getOrdersCountAttribute(): int
    {
        return $this->orders()->count();
    }

    public function getWishlistCountAttribute(): int
    {
        return $this->wishlists()->count();
    }

    public function isAdmin(): bool
    {
        $role = strtoupper($this->role ?? '');

        return $role === 'ADMIN';
    }
}
