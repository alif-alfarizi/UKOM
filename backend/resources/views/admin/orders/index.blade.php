@extends('layouts.admin')

@section('title', 'Manajemen Pesanan')
@section('page-title', 'Daftar Pesanan Pelanggan')
@section('page-subtitle', 'Pantau dan perbarui status transaksi belanja SportShop secara real-time')

@section('content')
<div class="bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden mb-8">
    
    <!-- Filter Tabs & Search Bar Header -->
    <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-slate-50/50">
        <!-- Status Filter Tabs -->
        <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold">
            <a href="{{ route('admin.orders.index') }}" class="px-3 py-2 rounded-xl transition-all {{ !request('status') ? 'bg-brand-600 text-white shadow-sm ring-1 ring-emerald-500/30' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Semua
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('status') === 'pending' ? 'bg-amber-500 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Menunggu
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('status') === 'processing' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Diproses
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'shipped']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('status') === 'shipped' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Dikirim
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'delivered']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('status') === 'delivered' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Selesai
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'cancelled']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('status') === 'cancelled' ? 'bg-rose-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Dibatalkan
            </a>
        </div>

        <!-- Search Order Form -->
        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex items-center space-x-2">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative min-w-[220px]">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari No. Pesanan / Nama..."
                    class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 bg-white font-medium">
            </div>
            <button type="submit" class="py-2 px-3.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-sm">
                Cari
            </button>
            @if(request('q'))
                <a href="{{ route('admin.orders.index', request('status') ? ['status' => request('status')] : []) }}" class="py-2 px-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- Orders Data Table -->
    <div class="table-container">
        <table class="w-full text-left border-collapse text-xs font-medium">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                    <th class="py-3 px-4">No. Pesanan & Waktu</th>
                    <th class="py-3 px-4">Pelanggan & Tujuan</th>
                    <th class="py-3 px-4">Rincian Barang</th>
                    <th class="py-3 px-4">Total Biaya</th>
                    <th class="py-3 px-4">Status Bayar</th>
                    <th class="py-3 px-4">Status Pesanan</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($orders as $order)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                            <a href="{{ route('admin.orders.show', $order->id) }}" class="hover:text-brand-600 transition-colors">
                                {{ $order->order_number }}
                            </a>
                            <span class="block text-[10px] text-slate-400 font-sans font-normal mt-0.5">
                                {{ $order->created_at->format('d M Y, H:i') }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-bold text-slate-800 block text-xs">{{ $order->shipping_name ?? $order->user?->name ?? 'Pelanggan' }}</span>
                            <span class="text-[10px] text-slate-400 font-mono">{{ $order->shipping_phone }}</span>
                            <span class="block text-[10px] text-slate-500 truncate max-w-[200px] mt-0.5">
                                {{ $order->shipping_city }}, {{ $order->shipping_province }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 font-semibold text-slate-600">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-slate-100 border border-slate-200 text-[11px]">
                                <i class="fa-solid fa-box text-slate-400 text-[10px]"></i>
                                {{ $order->items->count() }} item ({{ $order->items->sum('quantity') }} pcs)
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-black text-slate-900 text-sm block tracking-tight">
                                Rp {{ number_format($order->total, 0, ',', '.') }}
                            </span>
                            <span class="text-[10px] text-slate-400 font-mono uppercase font-bold">{{ $order->payment_method }}</span>
                        </td>
                        <td class="py-3.5 px-4">
                            @if(str_contains(strtoupper($order->payment_status), 'LUNAS'))
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <i class="fa-solid fa-check mr-1.5 text-emerald-600 text-[9px]"></i> {{ $order->payment_status }}
                                </span>
                            @elseif(str_contains(strtoupper($order->payment_status), 'DITOLAK') || str_contains(strtoupper($order->payment_status), 'GAGAL'))
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                    <i class="fa-solid fa-xmark mr-1.5 text-rose-600 text-[9px]"></i> {{ $order->payment_status }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 animate-pulse">
                                    <i class="fa-solid fa-clock mr-1.5 text-amber-600 text-[9px]"></i> {{ $order->payment_status }}
                                </span>
                            @endif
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
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Dibatalkan
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span> Menunggu
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <a href="{{ route('admin.orders.show', $order->id) }}" class="inline-flex items-center justify-center py-1.5 px-3 rounded-xl bg-brand-50 hover:bg-brand-600 hover:text-white text-brand-700 font-bold transition-all shadow-sm">
                                <span>Detail</span>
                                <i class="fa-solid fa-angle-right text-[10px] ml-1.5"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-16 text-center text-slate-400">
                            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-box-archive text-2xl"></i>
                            </div>
                            <p class="font-bold text-slate-700 text-sm">Tidak ada pesanan ditemukan</p>
                            <p class="text-xs text-slate-400 mt-1">Coba sesuaikan tab filter atau kata kunci nomor pesanan.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
        {{ $orders->links() }}
    </div>
</div>
@endsection
