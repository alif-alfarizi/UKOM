<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    /**
     * POST /api/midtrans/notification
     * Menerima notifikasi status pembayaran dari Midtrans.
     * Endpoint ini di luar auth:sanctum dan dikecualikan dari CSRF.
     */
    public function handle(Request $request)
    {
        $payload = $request->all();

        // 1. Verifikasi signature_key
        $serverKey   = config('midtrans.signature_key') ?: config('midtrans.server_key');
        $orderId     = $payload['order_id'] ?? '';
        $statusCode  = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';

        if (!is_string($serverKey) || trim($serverKey) === '') {
            Log::error('Midtrans webhook ditolak karena signature key belum dikonfigurasi.');

            return response()->json(['message' => 'Webhook pembayaran belum dikonfigurasi.'], 503);
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        $received = $payload['signature_key'] ?? '';

        if (!hash_equals($expected, $received)) {
            Log::warning('Midtrans webhook: signature tidak valid', ['order_id' => $orderId]);

            \App\Models\PaymentLog::create([
                'midtrans_order_id'  => $orderId,
                'transaction_status' => $payload['transaction_status'] ?? null,
                'payment_type'       => $payload['payment_type'] ?? null,
                'fraud_status'       => $payload['fraud_status'] ?? null,
                'gross_amount'       => isset($payload['gross_amount']) ? (int) $payload['gross_amount'] : null,
                'signature_valid'    => false,
                'payload'            => $payload,
            ]);

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        // 2. Cari order berdasarkan midtrans_order_id
        $order = Order::with('items')
            ->where('midtrans_order_id', $orderId)
            ->first();

        if (!$order) {
            // Fallback: cari via order_number (percobaan pertama tanpa suffix)
            $order = Order::with('items')
                ->where('order_number', $orderId)
                ->first();
        }

        if (!$order) {
            Log::warning('Midtrans webhook: order tidak ditemukan', ['order_id' => $orderId]);
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        // 3. Cocokkan gross_amount dengan total order (dukung format desimal .00 maupun integer string)
        if ((int) round((float) $grossAmount) !== (int) $order->total) {
            Log::warning('Midtrans webhook: gross_amount tidak cocok', [
                'order_number'  => $order->order_number,
                'expected'      => (int) $order->total,
                'received'      => $grossAmount,
            ]);
            return response()->json(['message' => 'Nominal tidak cocok.'], 422);
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus       = $payload['fraud_status'] ?? '';
        $transactionId     = $payload['transaction_id'] ?? null;
        $paymentType       = $payload['payment_type'] ?? null;

        // 4. Proses dalam DB transaction dengan lock agar idempoten
        DB::transaction(function () use ($order, $orderId, $transactionStatus, $fraudStatus, $transactionId, $paymentType, $payload) {
            /** @var Order $locked */
            $locked = Order::lockForUpdate()->find($order->id);

            // Idempoten: jangan turunkan status dari LUNAS ke status lain
            if ($locked->payment_status === PaymentStatus::LUNAS && $transactionStatus !== 'refund') {
                return;
            }

            $wasCancelled = $locked->status === Order::STATUS_CANCELLED;
            $newPaymentStatus = $locked->payment_status;
            $newOrderStatus   = $locked->status;
            $paidAt           = $locked->paid_at;

            switch ($transactionStatus) {
                case 'capture':
                    if ($fraudStatus === 'challenge') {
                        $newPaymentStatus = PaymentStatus::DIPERIKSA;
                    } else {
                        $newPaymentStatus = PaymentStatus::LUNAS;
                        $newOrderStatus   = $wasCancelled ? Order::STATUS_CANCELLED : 'processing';
                        $paidAt           = now();
                    }
                    break;

                case 'settlement':
                    $newPaymentStatus = PaymentStatus::LUNAS;
                    $newOrderStatus   = $wasCancelled ? Order::STATUS_CANCELLED : 'processing';
                    $paidAt           = now();
                    break;

                case 'pending':
                    if (!$wasCancelled) {
                        $newPaymentStatus = PaymentStatus::MENUNGGU_PEMBAYARAN;
                        $newOrderStatus   = 'pending';
                    }
                    break;

                case 'deny':
                case 'failure':
                    $newPaymentStatus = PaymentStatus::GAGAL;
                    break;

                case 'cancel':
                    $newPaymentStatus = PaymentStatus::DIBATALKAN;
                    $newOrderStatus   = 'cancelled';
                    break;

                case 'expire':
                    $newPaymentStatus = PaymentStatus::KEDALUWARSA;
                    $newOrderStatus   = 'cancelled';
                    break;
            }

            $locked->payment_status           = $newPaymentStatus;
            $locked->status                   = $newOrderStatus;
            $locked->midtrans_transaction_id  = $transactionId ?? $locked->midtrans_transaction_id;
            $locked->midtrans_payment_type    = $paymentType ?? $locked->midtrans_payment_type;
            $locked->paid_at                  = $paidAt;

            // Petakan payment_type ke payment_method yang lebih ramah
            if ($paymentType) {
                $locked->payment_method = $this->mapPaymentType($paymentType, $payload);
            }

            $locked->save();

            if ($wasCancelled && in_array($transactionStatus, ['capture', 'settlement'], true)) {
                Log::warning('Midtrans mengonfirmasi pembayaran untuk order yang telah dibatalkan; tindak lanjut refund manual diperlukan.', [
                    'order_number' => $locked->order_number,
                    'transaction_status' => $transactionStatus,
                ]);
            }

            \App\Models\PaymentLog::create([
                'order_id'           => $locked->id,
                'midtrans_order_id'  => $orderId,
                'transaction_status' => $transactionStatus,
                'payment_type'       => $paymentType,
                'fraud_status'       => $fraudStatus,
                'gross_amount'       => (int) $locked->total,
                'signature_valid'    => true,
                'payload'            => $payload,
            ]);

            Log::info('Midtrans webhook diproses', [
                'order_number'      => $locked->order_number,
                'transaction_status' => $transactionStatus,
                'payment_status'    => $newPaymentStatus,
            ]);
        });

        // 5. Selalu balas 200 agar Midtrans tidak retry
        return response()->json(['message' => 'OK']);
    }

    private function mapPaymentType(string $type, array $payload): string
    {
        return match ($type) {
            'bank_transfer'           => 'Transfer Bank / Virtual Account',
            'echannel'                => 'Mandiri Bill',
            'bca_klikbca'            => 'KlikBCA',
            'bca_klikpay'            => 'BCA KlikPay',
            'cimb_clicks'            => 'CIMB Clicks',
            'danamon_online'          => 'Danamon Online',
            'qris'                    => 'QRIS',
            'gopay'                   => 'GoPay',
            'shopeepay'               => 'ShopeePay',
            'kredivo'                 => 'Kredivo',
            'akulaku'                 => 'Akulaku',
            'cstore'                  => 'Gerai (Alfamart/Indomaret)',
            'credit_card'             => 'Kartu Kredit',
            default                   => $type,
        };
    }
}
