<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        MidtransConfig::$serverKey    = config('midtrans.server_key');
        MidtransConfig::$isProduction = config('midtrans.is_production', false);
        MidtransConfig::$isSanitized  = config('midtrans.is_sanitized', true);
        MidtransConfig::$is3ds        = config('midtrans.is_3ds', true);
        MidtransConfig::$curlOptions  = [
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
    }

    /**
     * Cek apakah Server Key Midtrans sudah diatur dengan kredensial aktif/riil (bukan dummy placeholder).
     */
    public function isConfigured(): bool
    {
        $key = config('midtrans.server_key');

        return !empty($key)
            && !str_contains($key, 'TEST_SPORTSHOP_KEY')
            && !str_contains($key, 'YOUR_')
            && !str_contains($key, 'PLACEHOLDER');
    }

    /**
     * Buat transaksi Snap di Midtrans dan kembalikan token + redirect_url.
     */
    public function createSnapTransaction(Order $order): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Midtrans belum dikonfigurasi.');
        }

        $order->loadMissing('items', 'user');

        // Hitung item_details dari order yang tersimpan di database
        $itemDetails = [];
        $itemTotal   = 0;

        foreach ($order->items as $item) {
            $price        = (int) $item->price;
            $qty          = (int) $item->quantity;
            $itemTotal   += $price * $qty;

            $itemDetails[] = [
                'id'       => (string) $item->id,
                'price'    => $price,
                'quantity' => $qty,
                'name'     => mb_substr($item->product_name, 0, 50),
            ];
        }

        // Tambahkan ongkos kirim sebagai item terpisah
        $shippingCost = (int) $order->shipping_cost;
        if ($shippingCost > 0) {
            $itemDetails[] = [
                'id'       => 'SHIPPING',
                'price'    => $shippingCost,
                'quantity' => 1,
                'name'     => 'Ongkos Kirim (' . ($order->courier ?? 'Kurir') . ')',
            ];
            $itemTotal += $shippingCost;
        }

        $grossAmount = (int) $order->total;

        // Pastikan jumlah item_details == gross_amount (wajib oleh Midtrans)
        if ($itemTotal !== $grossAmount) {
            Log::error('Midtrans: item_details total tidak cocok dengan gross_amount', [
                'order_number' => $order->order_number,
                'item_total'   => $itemTotal,
                'gross_amount' => $grossAmount,
            ]);
            throw new \RuntimeException(
                "Total item ({$itemTotal}) tidak cocok dengan total order ({$grossAmount}). Hubungi administrator."
            );
        }

        $midtransOrderId = $order->midtrans_order_id ?? $order->order_number;

        $params = [
            'transaction_details' => [
                'order_id'     => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details'    => $itemDetails,
            'customer_details' => [
                'first_name' => $order->shipping_name ?? ($order->user->name ?? 'Pelanggan'),
                'email'      => $order->user->email ?? 'customer@sportshop.id',
                'phone'      => $order->shipping_phone ?? '',
                'shipping_address' => [
                    'first_name'   => $order->shipping_name ?? '',
                    'phone'        => $order->shipping_phone ?? '',
                    'address'      => $order->shipping_address ?? '',
                    'city'         => $order->shipping_city ?? '',
                    'postal_code'  => $order->shipping_postal ?? '',
                    'country_code' => 'IDN',
                ],
            ],
            // Aktifkan metode pembayaran Midtrans Sandbox resmi
            'enabled_payments' => [
                'bca_va',
                'bni_va',
                'bri_va',
                'echannel',      // Mandiri Bill Payment
                'permata_va',
                'other_va',
                'gopay',
                'shopeepay',
                'qris',
                'credit_card',
            ],
            'credit_card' => [
                'secure' => true,
            ],
            'expiry' => [
                'unit'     => 'hours',
                'duration' => 24,
            ],
            'callbacks' => [
                'finish' => request() ? request()->getSchemeAndHttpHost() . '/payment/finish' : url('/payment/finish'),
            ],
        ];

        // Panggil Midtrans Snap API resmi (Sandbox / Production)
        try {
            $result = Snap::createTransaction($params);

            return [
                'token'        => $result->token,
                'redirect_url' => $result->redirect_url,
            ];
        } catch (\Throwable $e) {
            Log::warning('Midtrans Snap API gagal dihubungi.', [
                'order_number' => $order->order_number,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Verifikasi signature_key dari webhook Midtrans.
     * sha512(order_id + status_code + gross_amount + SERVER_KEY)
     */
    public function verifySignature(array $payload): bool
    {
        $orderId     = $payload['order_id'] ?? '';
        $statusCode  = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $serverKey   = config('midtrans.server_key');

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        $received = $payload['signature_key'] ?? '';

        return hash_equals($expected, $received);
    }

    /**
     * Cek status transaksi langsung ke API Midtrans (untuk fallback/polling).
     */
    public function getStatus(string $orderId): object
    {
        return Transaction::status($orderId);
    }
}
