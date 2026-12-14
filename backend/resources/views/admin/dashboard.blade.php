@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Ringkasan Dashboard')
@section('page-subtitle', 'Statistik performa penjualan dan operasional SportShop secara real-time')

@section('content')
<!-- Welcome Banner with Quick Shortcuts -->
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-brand-900 via-brand-800 to-brand-700 text-white p-6 md:p-8 mb-8 shadow-card">
    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur border border-white/15 text-emerald-200 text-xs font-semibold mb-3">
                <span class="w-2 h-2 rounded-full bg-accent animate-ping"></span>
                <span>Portal Manajemen SportShop Online</span>
            </div>
            <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight font-display">
                Selamat Datang, {{ Auth::user()->name ?? 'Administrator' }}!
            </h2>
            <p class="text-emerald-100/80 text-sm mt-1 max-w-xl">
                Pantau pesanan masuk, verifikasi transaksi Midtrans, dan kelola katalog produk olahraga terkini dalam satu tempat.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.products.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold shadow-md transition-all active:scale-[0.98]">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Tambah Produk</span>
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-semibold backdrop-blur transition-all">
                <i class="fa-solid fa-clock text-xs text-amber-300"></i>
                <span>Pesanan Baru ({{ $pendingOrders }})</span>
            </a>
        </div>
    </div>

    <!-- Decorative background elements -->
    <div class="absolute -right-10 -bottom-10 w-60 h-60 rounded-full bg-emerald-500/10 blur-2xl pointer-events-none"></div>
    <div class="absolute -left-10 -top-10 w-48 h-48 rounded-full bg-accent/10 blur-2xl pointer-events-none"></div>
</div>

<!-- Grid 4 Primary KPI Statistics Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    
    <!-- Total Penjualan / Revenue -->
    <div class="bg-white rounded-2xl p-5 border border-[#E2E8E2] shadow-soft hover:shadow-card-hover transition-all duration-200 relative overflow-hidden group">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Penjualan</p>
                <h3 class="text-2xl font-black text-slate-900 mt-1 tracking-tight">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</h3>
                <div class="inline-flex items-center text-[11px] font-semibold text-emerald-700 mt-2.5 bg-emerald-50 border border-emerald-200/60 px-2.5 py-0.5 rounded-full">
                    <i class="fa-solid fa-arrow-trend-up mr-1.5 text-[10px]"></i> Transaksi Terbayar
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center text-xl group-hover:scale-110 transition-transform flex-shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-400"></div>
    </div>

    <!-- Total Pesanan -->
    <div class="bg-white rounded-2xl p-5 border border-[#E2E8E2] shadow-soft hover:shadow-card-hover transition-all duration-200 relative overflow-hidden group">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Pesanan</p>
                <h3 class="text-2xl font-black text-slate-900 mt-1 tracking-tight">{{ number_format($totalOrders, 0, ',', '.') }}</h3>
                <div class="inline-flex items-center text-[11px] font-semibold text-blue-700 mt-2.5 bg-blue-50 border border-blue-200/60 px-2.5 py-0.5 rounded-full">
                    <i class="fa-solid fa-circle-check mr-1.5 text-[10px]"></i> {{ $deliveredOrders }} pesanan selesai
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center text-xl group-hover:scale-110 transition-transform flex-shrink-0">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-blue-500 to-indigo-500"></div>
    </div>

    <!-- Verifikasi Bayar (Action Required) -->
    <div class="bg-white rounded-2xl p-5 border border-[#E2E8E2] shadow-soft hover:shadow-card-hover transition-all duration-200 relative overflow-hidden group">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Verifikasi Bayar</p>
                <h3 class="text-2xl font-black text-slate-900 mt-1 tracking-tight">{{ $pendingPayments }}</h3>
                @if($pendingPayments > 0)
                    <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center text-[11px] font-bold text-amber-800 mt-2.5 bg-amber-50 border border-amber-200 px-2.5 py-0.5 rounded-full hover:bg-amber-100 transition-colors">
                        <i class="fa-solid fa-bell mr-1.5 text-amber-600 animate-bounce text-[10px]"></i> Perlu Verifikasi &rarr;
                    </a>
                @else
                    <span class="inline-flex items-center text-[11px] font-semibold text-slate-500 mt-2.5 bg-slate-50 border border-slate-200/60 px-2.5 py-0.5 rounded-full">
                        <i class="fa-solid fa-check-double mr-1.5 text-emerald-600 text-[10px]"></i> Semua Terverifikasi
                    </span>
                @endif
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center text-xl group-hover:scale-110 transition-transform flex-shrink-0">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-500 to-orange-400"></div>
    </div>

    <!-- Total Katalog Produk -->
    <div class="bg-white rounded-2xl p-5 border border-[#E2E8E2] shadow-soft hover:shadow-card-hover transition-all duration-200 relative overflow-hidden group">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Produk</p>
                <h3 class="text-2xl font-black text-slate-900 mt-1 tracking-tight">{{ $totalProducts }}</h3>
                <span class="inline-flex items-center text-[11px] font-semibold text-purple-700 mt-2.5 bg-purple-50 border border-purple-200/60 px-2.5 py-0.5 rounded-full">
                    <i class="fa-solid fa-boxes-stacked mr-1.5 text-[10px]"></i> {{ number_format($totalStock, 0, ',', '.') }} unit total
                </span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-700 border border-purple-100 flex items-center justify-center text-xl group-hover:scale-110 transition-transform flex-shrink-0">
                <i class="fa-solid fa-shoe-prints"></i>
            </div>
        </div>
        <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-purple-500 to-pink-500"></div>
    </div>
</div>

<!-- Status Operasional Pipeline Pesanan -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="bg-white rounded-2xl p-4 border border-[#E2E8E2] hover:border-amber-400 shadow-soft hover:shadow-card transition-all flex items-center space-x-3 group">
        <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center font-bold flex-shrink-0 group-hover:bg-amber-100 transition-colors">
            <i class="fa-solid fa-hourglass-start"></i>
        </div>
        <div>
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Menunggu</span>
            <span class="text-xl font-black text-slate-900">{{ $pendingOrders }}</span>
        </div>
    </a>

    <a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" class="bg-white rounded-2xl p-4 border border-[#E2E8E2] hover:border-blue-400 shadow-soft hover:shadow-card transition-all flex items-center space-x-3 group">
        <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center font-bold flex-shrink-0 group-hover:bg-blue-100 transition-colors">
            <i class="fa-solid fa-arrows-rotate"></i>
        </div>
        <div>
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Diproses</span>
            <span class="text-xl font-black text-slate-900">{{ $processingOrders }}</span>
        </div>
    </a>

    <a href="{{ route('admin.orders.index', ['status' => 'shipped']) }}" class="bg-white rounded-2xl p-4 border border-[#E2E8E2] hover:border-indigo-400 shadow-soft hover:shadow-card transition-all flex items-center space-x-3 group">
        <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center justify-center font-bold flex-shrink-0 group-hover:bg-indigo-100 transition-colors">
            <i class="fa-solid fa-truck"></i>
        </div>
        <div>
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Dikirim</span>
            <span class="text-xl font-black text-slate-900">{{ $shippedOrders }}</span>
        </div>
    </a>

    <a href="{{ route('admin.orders.index', ['status' => 'delivered']) }}" class="bg-white rounded-2xl p-4 border border-[#E2E8E2] hover:border-emerald-400 shadow-soft hover:shadow-card transition-all flex items-center space-x-3 group">
        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center font-bold flex-shrink-0 group-hover:bg-emerald-100 transition-colors">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <div>
            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Selesai</span>
            <span class="text-xl font-black text-slate-900">{{ $deliveredOrders }}</span>
        </div>
    </a>
</div>

<!-- Main Split Section: Recent Orders & Alerts/Reviews -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Left Column (2 Cols): Latest Orders Table -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden flex flex-col">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">Pesanan Terbaru</h2>
                    <p class="text-[11px] text-slate-400">Transaksi masuk dari aplikasi pelanggan</p>
                </div>
            </div>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1.5 py-1 px-3 rounded-lg hover:bg-brand-50 transition-colors">
                <span>Lihat Semua</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <div class="table-container flex-1">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                        <th class="py-3 px-4">No. Pesanan</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Total</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-medium">
                    @forelse($latestOrders as $order)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="hover:text-brand-600 transition-colors">
                                    {{ $order->order_number }}
                                </a>
                                <span class="block text-[10px] text-slate-400 font-sans font-normal">{{ $order->created_at->format('d M Y, H:i') }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-800 block">{{ $order->shipping_name ?? $order->user?->name ?? 'Pelanggan' }}</span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $order->courier }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-black text-slate-900">
                                Rp {{ number_format($order->total, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($order->status === 'delivered')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Selesai
                                    </span>
                                @elseif($order->status === 'processing')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-1.5"></span> Diproses
                                    </span>
                                @elseif($order->status === 'shipped')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 mr-1.5"></span> Dikirim
                                    </span>
                                @elseif($order->status === 'cancelled')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Batal
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span> Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-slate-100 hover:bg-brand-600 hover:text-white text-slate-700 transition-colors shadow-sm" title="Lihat Rincian Pesanan">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-inbox text-xl"></i>
                                </div>
                                <p class="font-bold text-slate-600">Belum ada transaksi pesanan</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Pesanan dari aplikasi pelanggan akan muncul di sini secara otomatis.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right Column (1 Col): Low Stock Alert & Recent Reviews -->
    <div class="space-y-6">
        
        <!-- Peringatan Stok Menipis -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] shadow-card p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm">Stok Menipis</h3>
                        <p class="text-[10px] text-slate-400">Perlu restock segera</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold bg-amber-100/80 text-amber-800 border border-amber-200 px-2 py-0.5 rounded-full">
                    &le; 15 unit
                </span>
            </div>

            <div class="space-y-2.5">
                @forelse($lowStockProducts as $lp)
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50/80 border border-slate-100 hover:border-slate-200 transition-colors">
                        <div class="flex items-center space-x-3 overflow-hidden">
                            <img src="{{ $lp->image_url ?: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80' }}"
                                 alt="{{ $lp->name }}"
                                 class="w-10 h-10 rounded-lg object-cover border border-slate-200 flex-shrink-0 bg-white">
                            <div class="truncate">
                                <a href="{{ route('admin.products.edit', $lp->id) }}" class="font-bold text-slate-900 text-xs hover:text-brand-600 truncate block">
                                    {{ $lp->name }}
                                </a>
                                <span class="text-[10px] text-slate-400 block truncate">
                                    {{ $lp->categoryRelation?->name ?? 'Sepatu' }} • {{ $lp->brand }}
                                </span>
                            </div>
                        </div>
                        <span class="font-black text-xs px-2.5 py-1 rounded-lg flex-shrink-0 {{ $lp->stock <= 5 ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                            {{ $lp->stock }} pcs
                        </span>
                    </div>
                @empty
                    <div class="py-6 text-center text-slate-400">
                        <i class="fa-solid fa-circle-check text-emerald-500 text-2xl mb-1.5 block"></i>
                        <p class="text-xs font-semibold text-slate-700">Semua Stok Aman</p>
                        <p class="text-[11px] text-slate-400">Tidak ada produk dengan stok menipis saat ini.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Ulasan Pembeli Terbaru -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] shadow-card p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center">
                        <i class="fa-solid fa-star text-xs"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm">Ulasan Terbaru</h3>
                        <p class="text-[10px] text-slate-400">Feedback dari pelanggan</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Ratings</span>
            </div>

            <div class="space-y-3">
                @forelse($latestReviews as $review)
                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100 space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-slate-800">{{ $review->user_name ?? 'Pelanggan SportShop' }}</span>
                            <div class="flex text-amber-400 text-[10px] gap-0.5">
                                @for($i = 0; $i < ($review->rating ?? 5); $i++)
                                    <i class="fa-solid fa-star"></i>
                                @endfor
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-600 line-clamp-2 italic">"{{ $review->comment ?? 'Kualitas produk sangat memuaskan!' }}"</p>
                        <span class="text-[10px] text-slate-400 font-medium block truncate">
                            <i class="fa-solid fa-shoe-prints text-[9px] mr-1 text-slate-300"></i> {{ $review->product?->name ?? 'Produk Olahraga' }}
                        </span>
                    </div>
                @empty
                    <div class="py-6 text-center text-slate-400">
                        <i class="fa-regular fa-comment-dots text-slate-300 text-2xl mb-1.5 block"></i>
                        <p class="text-xs font-semibold text-slate-700">Belum Ada Ulasan</p>
                        <p class="text-[11px] text-slate-400">Ulasan pembeli akan tampil di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
