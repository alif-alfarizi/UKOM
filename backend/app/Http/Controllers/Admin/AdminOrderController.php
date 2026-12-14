<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'items']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('order_number', 'like', "%{$q}%")
                    ->orWhere('shipping_name', 'like', "%{$q}%")
                    ->orWhere('shipping_phone', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
                    });
            });
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show($id)
    {
        $order = Order::with(['user', 'items.product'])->findOrFail($id);
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status'          => 'required|in:pending,processing,shipped,delivered,cancelled',
            'tracking_number' => 'nullable|string|max:100',
            'notes'           => 'nullable|string',
        ]);

        $newStatus = $validated['status'];

        $result = DB::transaction(function () use ($id, $newStatus, $validated, $request) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($id);
            $oldStatus = $order->status;

            if ($oldStatus === $newStatus) {
                return ['status' => 'unchanged'];
            }

            if ($newStatus === 'cancelled' && $order->payment_status === PaymentStatus::LUNAS) {
                return ['status' => 'paid'];
            }

            if (
                $newStatus === 'delivered'
                && $order->payment_status !== PaymentStatus::LUNAS
                && $order->payment_method !== 'cod'
            ) {
                return ['status' => 'unpaid_online'];
            }

            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                        Product::where('id', $item->product_id)->decrement('sold_count', $item->quantity);
                    }

                    if ($item->product_variant_id) {
                        ProductVariant::where('id', $item->product_variant_id)->increment('stock', $item->quantity);
                    }
                }
                $order->payment_status = PaymentStatus::DIBATALKAN;
            } elseif ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)->decrement('stock', $item->quantity);
                        Product::where('id', $item->product_id)->increment('sold_count', $item->quantity);
                    }

                    if ($item->product_variant_id) {
                        ProductVariant::where('id', $item->product_variant_id)->decrement('stock', $item->quantity);
                    }
                }
            }

            $order->status = $newStatus;

            if ($newStatus === 'delivered' && $order->payment_status !== PaymentStatus::LUNAS) {
                $order->payment_status = PaymentStatus::LUNAS;
                $order->paid_at        = $order->paid_at ?? now();
            }

            if ($request->filled('tracking_number')) {
                $order->tracking_number = $validated['tracking_number'];
                $order->shipped_at = $order->shipped_at ?? now();
            }

            if ($request->filled('notes')) {
                $order->notes = $validated['notes'];
            }

            $order->save();

            return ['status' => 'updated', 'order_number' => $order->order_number];
        });

        if ($result['status'] === 'unchanged') {
            return back()->with('info', 'Status pesanan tidak berubah.');
        }

        if ($result['status'] === 'paid') {
            return back()->with('error', 'Pesanan yang sudah lunas tidak dapat dibatalkan sebelum proses refund tersedia.');
        }

        if ($result['status'] === 'unpaid_online') {
            return back()->with('error', 'Pesanan online harus lunas sebelum ditandai selesai.');
        }

        return back()->with('success', "Status pesanan {$result['order_number']} berhasil diperbarui menjadi: " . strtoupper($newStatus));
    }
}
