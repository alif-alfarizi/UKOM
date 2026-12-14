<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentApiController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    /**
     * POST /api/orders/{order}/payment
     * Buat atau ambil ulang Snap token untuk order milik user yang login.
     */
    public function createPayment(Request $request, Order $order)
    {
        $user = $request->user();

        // Pastikan order milik user yang login (cegah IDOR)
        if ($order->user_id !== $user->id) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        // Validasi kondisi order
        if ($order->payment_method === 'cod') {
            return response()->json(['message' => 'Pesanan COD tidak memerlukan pembayaran online.'], 422);
        }

        if ($order->payment_status === PaymentStatus::LUNAS) {
            return response()->json(['message' => 'Pesanan ini sudah lunas.'], 422);
        }

        if ($order->status === 'cancelled') {
            return response()->json(['message' => 'Pesanan sudah dibatalkan.'], 422);
        }

        if (!$this->midtrans->isConfigured()) {
            return response()->json([
                'message' => 'Pembayaran belum dikonfigurasi. Silakan hubungi administrator.',
            ], 503);
        }

        // Gunakan ulang token valid, tetapi jangan memakai token lokal lama.
        if ($order->hasValidSnapToken()) {
            $isMockToken = str_starts_with($order->snap_token ?? '', 'SNAP-SB-');
            if (!($isMockToken && $this->midtrans->isConfigured())) {
                return response()->json([
                    'order_id'     => $order->id,
                    'order_number' => $order->order_number,
                    'snap_token'   => $order->snap_token,
                    'redirect_url' => $order->snap_redirect_url,
                    'client_key'   => config('midtrans.client_key'),
                    'expires_at'   => $order->payment_expires_at?->toIso8601String(),
                ]);
            }
        }

        // Tentukan midtrans_order_id: order_number pada percobaan pertama,
        // lalu tambahkan suffix -2, -3, dst. agar unik di Midtrans
        $baseId  = $order->order_number;
        $attempt = 1;

        if ($order->midtrans_order_id) {
            // Ambil suffix terakhir jika ada
            if (preg_match('/-(\d+)$/', $order->midtrans_order_id, $m)) {
                $attempt = (int) $m[1] + 1;
            } else {
                $attempt = 2;
            }
        }

        $midtransOrderId = $attempt === 1 ? $baseId : $baseId . '-' . $attempt;
        $order->midtrans_order_id = $midtransOrderId;
        $order->save();

        try {
            $result = $this->midtrans->createSnapTransaction($order);

            $expiresAt = now()->addHours(24);

            $order->update([
                'snap_token'         => $result['token'],
                'snap_redirect_url'  => $result['redirect_url'],
                'payment_expires_at' => $expiresAt,
            ]);

            return response()->json([
                'order_id'     => $order->id,
                'order_number' => $order->order_number,
                'snap_token'   => $result['token'],
                'redirect_url' => $result['redirect_url'],
                'client_key'   => config('midtrans.client_key'),
                'expires_at'   => $expiresAt->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Midtrans createSnapTransaction gagal', [
                'order_number' => $order->order_number,
                'error'        => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Pembayaran belum dapat diproses. Silakan coba lagi nanti.',
            ], 502);
        }
    }

    /**
     * GET/POST /api/orders/{order}/payment/status
     * Cek status transaksi pembayaran langsung ke Midtrans API Sandbox/Production
     * dan sinkronkan hasilnya ke database pesanan.
     */
    public function checkStatus(Request $request, Order $order)
    {
        $user = $request->user();

        // Pastikan order milik user yang login (cegah IDOR)
        if ($order->user_id !== $user->id) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if ($order->payment_method === 'cod') {
            return response()->json([
                'order'   => $order->fresh(['items']),
                'message' => 'Pesanan COD tidak memerlukan pengecekan Midtrans.',
            ]);
        }

        // Jika pesanan sudah lunas dari webhook, tidak perlu memanggil Midtrans lagi.
        if ($order->payment_status === PaymentStatus::LUNAS) {
            return response()->json([
                'success'         => true,
                'order'           => $order->fresh(['items']),
                'payment_status'  => PaymentStatus::LUNAS,
                'midtrans_status' => 'settlement',
                'message'         => 'Pembayaran telah berhasil diselesaikan.',
            ]);
        }

        if (!$this->midtrans->isConfigured()) {
            return response()->json([
                'message' => 'Pengecekan pembayaran belum dikonfigurasi. Silakan hubungi administrator.',
            ], 503);
        }

        $midtransOrderId = $order->midtrans_order_id ?? $order->order_number;

        try {
            $statusObj = $this->midtrans->getStatus($midtransOrderId);
            $payload   = json_decode(json_encode($statusObj), true);

            $transactionStatus = $payload['transaction_status'] ?? '';
            $fraudStatus       = $payload['fraud_status'] ?? '';
            $transactionId     = $payload['transaction_id'] ?? null;
            $paymentType       = $payload['payment_type'] ?? null;

            $newPaymentStatus = $order->payment_status;
            $newOrderStatus   = $order->status;
            $paidAt           = $order->paid_at;
            $wasCancelled = $order->status === 'cancelled';

            switch ($transactionStatus) {
                case 'capture':
                    if ($fraudStatus === 'challenge') {
                        $newPaymentStatus = PaymentStatus::DIPERIKSA;
                    } else {
                        $newPaymentStatus = PaymentStatus::LUNAS;
                        $newOrderStatus   = $wasCancelled ? 'cancelled' : 'processing';
                        $paidAt           = $paidAt ?? now();
                    }
                    break;

                case 'settlement':
                    $newPaymentStatus = PaymentStatus::LUNAS;
                    $newOrderStatus   = $wasCancelled ? 'cancelled' : 'processing';
                    $paidAt           = $paidAt ?? now();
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

            // Update jika ada perubahan status
            $order->update([
                'payment_status'          => $newPaymentStatus,
                'status'                  => $newOrderStatus,
                'midtrans_transaction_id' => $transactionId ?? $order->midtrans_transaction_id,
                'midtrans_payment_type'   => $paymentType ?? $order->midtrans_payment_type,
                'paid_at'                 => $paidAt,
            ]);

            \App\Models\PaymentLog::create([
                'order_id'           => $order->id,
                'midtrans_order_id'  => $midtransOrderId,
                'transaction_status' => $transactionStatus,
                'payment_type'       => $paymentType,
                'fraud_status'       => $fraudStatus,
                'gross_amount'       => (int) $order->total,
                'signature_valid'    => true,
                'payload'            => $payload,
            ]);

            return response()->json([
                'success'         => true,
                'order'           => $order->fresh(['items']),
                'payment_status'  => $newPaymentStatus,
                'midtrans_status' => $transactionStatus,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengecek status transaksi ke Midtrans.', [
                'order_id' => $order->id,
                'exception' => $e::class,
                'error'    => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Status pembayaran belum dapat diperiksa. Silakan coba lagi nanti.',
            ], 502);
        }
    }
}
