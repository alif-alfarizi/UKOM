<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $totalProducts = Product::count();
        $totalStock = Product::sum('stock');
        $totalOrders = Order::count();

        $pendingOrders = Order::where('status', 'pending')->count();
        $processingOrders = Order::where('status', 'processing')->count();
        $shippedOrders = Order::where('status', 'shipped')->count();
        $deliveredOrders = Order::where('status', 'delivered')->count();
        $cancelledOrders = Order::where('status', 'cancelled')->count();

        // Pembayaran yang butuh verifikasi
        $pendingPayments = Order::where('payment_status', 'MENUNGGU PEMBAYARAN')->count();

        // Total omset penjualan (pesanan lunas / bukan cancelled)
        $totalRevenue = Order::whereIn('status', ['processing', 'shipped', 'delivered'])->sum('total');

        $totalCustomers = User::where('role', 'USER')->count();

        // 6 Pesanan Terbaru
        $latestOrders = Order::with('user')->latest()->take(6)->get();

        // Produk dengan stok menipis (<= 15)
        $lowStockProducts = Product::where('stock', '<=', 15)->orderBy('stock', 'asc')->take(5)->get();

        // Review terbaru
        $latestReviews = Review::with('product')->latest()->take(4)->get();

        return view('admin.dashboard', compact(
            'totalProducts',
            'totalStock',
            'totalOrders',
            'pendingOrders',
            'processingOrders',
            'shippedOrders',
            'deliveredOrders',
            'cancelledOrders',
            'pendingPayments',
            'totalRevenue',
            'totalCustomers',
            'latestOrders',
            'lowStockProducts',
            'latestReviews'
        ));
    }
}
