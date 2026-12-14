<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminShippingController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user')->whereIn('status', ['processing', 'shipped', 'delivered']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('tracking_number', 'like', "%{$q}%")
                    ->orWhere('order_number', 'like', "%{$q}%")
                    ->orWhere('shipping_name', 'like', "%{$q}%");
            });
        }

        $shipments = $query->latest()->paginate(10)->withQueryString();

        return view('admin.shipping.index', compact('shipments'));
    }

    public function update(Request $request, $id)
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'courier' => 'required|string|max:100',
            'tracking_number' => 'required|string|max:100',
            'status' => 'required|in:processing,shipped,delivered',
        ]);

        $order->update([
            'courier' => $validated['courier'],
            'tracking_number' => $validated['tracking_number'],
            'status' => $validated['status'],
        ]);

        return back()->with('success', "Informasi pengiriman pesanan {$order->order_number} berhasil diperbarui.");
    }
}
