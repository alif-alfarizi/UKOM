<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user');

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', 'like', '%' . $request->payment_method . '%');
        }

        $payments = $query->latest()->paginate(10)->withQueryString();

        return view('admin.payments.index', compact('payments'));
    }

    /**
     * Verifikasi manual oleh admin (hanya untuk kasus edge/manual).
     * Pembayaran via Midtrans sudah otomatis via webhook.
     */
    public function verify(Request $request, $id)
    {
        $result = DB::transaction(function () use ($id) {
            $order = Order::lockForUpdate()->findOrFail($id);

            if ($order->status === 'cancelled') {
                return ['status' => 'cancelled'];
            }

            if ($order->payment_status === PaymentStatus::LUNAS) {
                return ['status' => 'paid'];
            }

            $order->payment_status = PaymentStatus::LUNAS;
            $order->paid_at        = $order->paid_at ?? now();

            if ($order->status === 'pending') {
                $order->status = 'processing';
            }
            $order->save();

            return ['status' => 'verified', 'order_number' => $order->order_number];
        });

        if ($result['status'] === 'cancelled') {
            return back()->with('error', 'Order yang dibatalkan tidak dapat diverifikasi sebagai lunas.');
        }

        if ($result['status'] === 'paid') {
            return back()->with('info', 'Pembayaran order ini sudah berstatus lunas.');
        }

        return back()->with('success', "Pembayaran untuk pesanan {$result['order_number']} berhasil DIVERIFIKASI (LUNAS). Status pesanan kini diproses.");
    }

    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $result = DB::transaction(function () use ($id, $validated) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($id);

            if ($order->payment_status === PaymentStatus::LUNAS) {
                return ['status' => 'paid'];
            }

            if ($order->status === 'cancelled') {
                return ['status' => 'cancelled'];
            }

            $order->payment_status = PaymentStatus::DIBATALKAN;
            $order->status         = 'cancelled';
            $order->notes          = ($order->notes ? $order->notes . ' | ' : '')
                                   . 'Alasan Penolakan: ' . $validated['reason'];
            $order->save();

            foreach ($order->items as $item) {
                if ($item->product_id) {
                    Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                    Product::where('id', $item->product_id)->decrement('sold_count', $item->quantity);
                }

                if ($item->product_variant_id) {
                    ProductVariant::where('id', $item->product_variant_id)->increment('stock', $item->quantity);
                }
            }

            return ['status' => 'rejected', 'order_number' => $order->order_number];
        });

        if ($result['status'] === 'paid') {
            return back()->with('error', 'Pembayaran yang sudah lunas tidak dapat ditolak tanpa proses refund.');
        }

        if ($result['status'] === 'cancelled') {
            return back()->with('info', 'Order ini sudah dibatalkan sebelumnya.');
        }

        return back()->with('warning', "Pembayaran untuk pesanan {$result['order_number']} DITOLAK. Pesanan dibatalkan dan stok dikembalikan.");
    }
}
