<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'midtrans_order_id',
        'transaction_status',
        'payment_type',
        'fraud_status',
        'gross_amount',
        'signature_valid',
        'payload',
        'created_at',
    ];

    protected $casts = [
        'gross_amount'    => 'integer',
        'signature_valid' => 'boolean',
        'payload'         => 'array',
        'created_at'      => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
