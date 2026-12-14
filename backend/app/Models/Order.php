<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    // Konstanta Status Pesanan
    public const STATUS_PENDING    = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED    = 'shipped';
    public const STATUS_DELIVERED  = 'delivered';
    public const STATUS_CANCELLED  = 'cancelled';

    // Konstanta Status Pembayaran
    public const PAYMENT_PENDING   = PaymentStatus::MENUNGGU_PEMBAYARAN;
    public const PAYMENT_COD       = PaymentStatus::MENUNGGU_COD;
    public const PAYMENT_PAID      = PaymentStatus::LUNAS;
    public const PAYMENT_FAILED    = PaymentStatus::GAGAL;
    public const PAYMENT_EXPIRED   = PaymentStatus::KEDALUWARSA;
    public const PAYMENT_CANCELLED = PaymentStatus::DIBATALKAN;
    public const PAYMENT_CHALLENGE = PaymentStatus::DIPERIKSA;

    protected $fillable = [
        'user_id',
        'order_number',
        'status',
        'payment_method',
        'payment_status',
        'subtotal',
        'shipping_cost',
        'total',
        'courier',
        'tracking_number',
        'shipping_name',
        'shipping_phone',
        'shipping_address',
        'shipping_city',
        'shipping_province',
        'shipping_postal',
        'notes',
        'snap_token',
        'snap_redirect_url',
        'midtrans_order_id',
        'midtrans_transaction_id',
        'midtrans_payment_type',
        'paid_at',
        'payment_expires_at',
        'shipped_at',
        'delivered_at',
    ];

    protected $casts = [
        'subtotal'           => 'integer',
        'shipping_cost'      => 'integer',
        'total'              => 'integer',
        'created_at'         => 'datetime:Y-m-d H:i:s',
        'paid_at'            => 'datetime',
        'payment_expires_at' => 'datetime',
        'shipped_at'         => 'datetime',
        'delivered_at'       => 'datetime',
    ];

    protected $appends = [
        'is_paid',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function paymentLogs()
    {
        return $this->hasMany(PaymentLog::class);
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->payment_status === PaymentStatus::LUNAS;
    }

    /**
     * Tandai pesanan sebagai lunas dan perbarui status transaksi.
     */
    public function markAsPaid(?string $transactionStatus = 'settlement', ?string $paymentType = null, ?string $transactionId = null): void
    {
        $this->update([
            'payment_status'          => PaymentStatus::LUNAS,
            'status'                  => self::STATUS_PROCESSING,
            'midtrans_transaction_id' => $transactionId ?? $this->midtrans_transaction_id,
            'midtrans_payment_type'   => $paymentType ?? $this->midtrans_payment_type,
            'paid_at'                 => now(),
        ]);
    }

    /**
     * Generator order_number unik (SPT-YYYYMMDD-XXX)
     * Aman dari race condition dengan retry loop dan DB transaction.
     */
    public static function generateOrderNumber(?\DateTimeInterface $date = null): string
    {
        $date = $date ?? now();
        $datePrefix = 'SPT-' . $date->format('Ymd') . '-';

        return DB::transaction(function () use ($datePrefix) {
            $latest = self::where('order_number', 'like', "{$datePrefix}%")
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('order_number');

            $sequence = 1;
            if ($latest && preg_match('/-(\d{3,})$/', $latest, $matches)) {
                $sequence = ((int) $matches[1]) + 1;
            }

            do {
                $candidate = $datePrefix . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
                $sequence++;
            } while (self::where('order_number', $candidate)->exists());

            return $candidate;
        });
    }

    /**
     * Cek apakah snap_token masih valid (belum kedaluwarsa & masih menunggu).
     */
    public function hasValidSnapToken(): bool
    {
        return $this->snap_token
            && $this->payment_expires_at
            && $this->payment_expires_at->isFuture()
            && $this->payment_status === PaymentStatus::MENUNGGU_PEMBAYARAN;
    }

    /**
     * Cek apakah order boleh diproses pembayarannya.
     */
    public function canRequestPayment(): bool
    {
        return $this->payment_method !== 'cod'
            && $this->payment_status !== PaymentStatus::LUNAS
            && $this->status !== self::STATUS_CANCELLED;
    }
}
