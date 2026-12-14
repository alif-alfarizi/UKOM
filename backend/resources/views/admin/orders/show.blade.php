@extends('layouts.admin')

@section('title', 'Detail Pesanan #' . $order->order_number)
@section('page-title', 'Detail Pesanan: ' . $order->order_number)
@section('page-subtitle', 'Informasi item produk, tujuan kirim, pembayaran Midtrans, dan pembaruan logistik')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-slate-500 hover:text-brand-600 inline-flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        <span>Kembali ke Daftar Pesanan</span>
    </a>
    <div class="flex items-center space-x-2">
        <span class="text-xs text-slate-400">Status Pesanan:</span>
        @if($order->status === 'delivered')
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                <i class="fa-solid fa-circle-check mr-1 text-emerald-600"></i> Selesai
            </span>
        @elseif($order->status === 'processing')
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                <i class="fa-solid fa-arrows-rotate mr-1 text-blue-600"></i> Diproses
            </span>
        @elseif($order->status === 'shipped')
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                <i class="fa-solid fa-truck mr-1 text-indigo-600"></i> Dikirim
            </span>
        @elseif($order->status === 'cancelled')
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                <i class="fa-solid fa-ban mr-1 text-rose-600"></i> Dibatalkan
            </span>
        @else
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                <i class="fa-solid fa-clock mr-1 text-amber-600"></i> Menunggu Konfirmasi
            </span>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    
    <!-- Left Column (2 Cols): Order Items & Shipping Address -->
    <div class="lg:col-span-2 space-y-6">
        
        <!-- Ordered Products Table Card -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-cart-shopping text-sm"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm">Daftar Produk Dipesan</h3>
                        <p class="text-[11px] text-slate-400">Item yang dibeli dalam transaksi ini</p>
                    </div>
                </div>
                <span class="text-xs font-bold text-slate-700 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                    {{ $order->items->count() }} Jenis Produk
                </span>
            </div>

            <div class="table-container">
                <table class="w-full text-left border-collapse text-xs font-medium">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                            <th class="py-3 px-4">Nama Produk</th>
                            <th class="py-3 px-4">Ukuran</th>
                            <th class="py-3 px-4">Harga Satuan</th>
                            <th class="py-3 px-4 text-center">Jumlah</th>
                            <th class="py-3 px-4 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($order->items as $item)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center space-x-3">
                                        <img src="{{ $item->image_url ?: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80' }}"
                                             alt="{{ $item->product_name }}"
                                             class="w-12 h-12 rounded-xl object-cover border border-slate-200 bg-slate-50 flex-shrink-0 shadow-sm"
                                             onerror="this.src='https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80'">
                                        <div>
                                            <span class="font-bold text-slate-900 block leading-tight">{{ $item->product_name }}</span>
                                            @if($item->color)
                                                <span class="text-[10px] text-slate-400 font-medium mt-0.5 block">Varian: {{ $item->color }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="bg-slate-100 text-slate-800 font-mono font-bold px-2 py-0.5 rounded border border-slate-200">
                                        {{ $item->size ?: 'Standard' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-700">
                                    Rp {{ number_format($item->price, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-center font-bold text-slate-900">
                                    {{ $item->quantity }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-black text-slate-900 text-sm">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Financial Subtotal Calculation Card -->
            <div class="p-5 bg-slate-50/80 border-t border-slate-100 space-y-2.5 text-xs font-medium">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal Produk:</span>
                    <span class="font-bold text-slate-800">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Ongkos Kirim Logistik ({{ $order->courier ?: 'Kurir Standar' }}):</span>
                    <span class="font-bold text-slate-800">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-900 font-black text-base pt-3 border-t border-slate-200">
                    <span>Total Keseluruhan Tagihan:</span>
                    <span class="text-brand-700 tracking-tight">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- Shipping & Recipient Card -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 shadow-card text-xs">
            <div class="flex items-center space-x-2.5 pb-3 mb-4 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-location-dot text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Alamat & Pengiriman</h3>
                    <p class="text-[11px] text-slate-400">Tujuan ekspedisi dan data kontak pembeli</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-2">
                    <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Penerima Paket</span>
                    <p class="font-bold text-slate-900 text-sm">{{ $order->shipping_name ?? '-' }}</p>
                    <p class="text-slate-600 font-mono"><i class="fa-solid fa-phone text-xs mr-1 text-slate-400"></i> {{ $order->shipping_phone ?? '-' }}</p>
                    <div class="mt-2 pt-2 border-t border-slate-100">
                        <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Alamat Tujuan</span>
                        <p class="text-slate-700 mt-1 leading-relaxed">{{ $order->shipping_address }}</p>
                        <p class="text-slate-500 font-semibold mt-1">
                            {{ $order->shipping_city }}, {{ $order->shipping_province }} ({{ $order->shipping_postal }})
                        </p>
                    </div>
                </div>

                <div class="space-y-2 bg-slate-50/80 p-4 rounded-xl border border-slate-200">
                    <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Ekspedisi & Kurir</span>
                    <p class="font-bold text-slate-900 text-sm flex items-center">
                        <i class="fa-solid fa-truck-fast text-brand-600 mr-2 text-xs"></i>
                        {{ $order->courier ?: 'Belum ditentukan' }}
                    </p>
                    
                    <div class="mt-3">
                        <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Nomor Resi Pengiriman</span>
                        <p class="font-mono font-bold text-brand-700 text-sm mt-0.5">
                            {{ $order->tracking_number ?: 'Belum Ada Nomor Resi' }}
                        </p>
                    </div>

                    @if($order->notes)
                        <div class="mt-3 pt-3 border-t border-slate-200">
                            <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Catatan Pembeli</span>
                            <p class="italic text-slate-700 mt-0.5">"{{ $order->notes }}"</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </div>

    <!-- Right Column (1 Col): Status Update & Payment Info -->
    <div class="space-y-6">
        
        <!-- Status Update Form Card -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] p-5 shadow-card text-xs">
            <div class="flex items-center space-x-2.5 pb-3 mb-4 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-arrows-spin text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Perbarui Status</h3>
                    <p class="text-[11px] text-slate-400">Ubah progres pemenuhan pesanan</p>
                </div>
            </div>

            <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="space-y-4 font-medium">
                @csrf
                @method('PUT')

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Status Pesanan <span class="text-rose-500">*</span>
                    </label>
                    <select name="status" class="admin-input font-bold">
                        <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending (Menunggu)</option>
                        <option value="processing" {{ $order->status === 'processing' ? 'selected' : '' }}>Processing (Sedang Diproses)</option>
                        <option value="shipped" {{ $order->status === 'shipped' ? 'selected' : '' }}>Shipped (Dalam Pengiriman)</option>
                        <option value="delivered" {{ $order->status === 'delivered' ? 'selected' : '' }}>Delivered (Pesanan Selesai)</option>
                        <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled (Batalkan Pesanan)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nomor Resi Logistik (Tracking)
                    </label>
                    <input type="text" name="tracking_number" value="{{ $order->tracking_number }}" placeholder="Contoh: JNE882910381ID"
                           class="admin-input font-mono font-bold">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Catatan Internal / Riwayat Status
                    </label>
                    <textarea name="notes" rows="2" placeholder="Catatan logistik atau informasi pembatalan..."
                              class="admin-input">{{ $order->notes }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-xl shadow-md shadow-brand-600/25 transition-all flex items-center justify-center space-x-2 active:scale-[0.98]">
                    <i class="fa-solid fa-check text-xs"></i>
                    <span>Simpan Perubahan Pesanan</span>
                </button>
            </form>
        </div>

        <!-- Payment Info Card -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] p-5 shadow-card text-xs space-y-3 font-medium">
            <div class="flex items-center space-x-2.5 pb-3 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-credit-card text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Status Pembayaran</h3>
                    <p class="text-[11px] text-slate-400">Gerbang pembayaran Midtrans</p>
                </div>
            </div>

            <div>
                <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Kanal Pembayaran:</span>
                <p class="font-bold text-slate-900 text-sm mt-0.5">
                    {{ $order->midtrans_payment_type ?? $order->payment_method }}
                </p>
            </div>

            <div>
                <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Status Bayar Saat Ini:</span>
                <p class="font-extrabold text-sm mt-0.5 {{ $order->payment_status === 'LUNAS' ? 'text-emerald-700' : 'text-amber-700' }}">
                    {{ $order->payment_status }}
                </p>
            </div>

            @if($order->paid_at)
                <div>
                    <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Waktu Pembayaran Sukses:</span>
                    <p class="font-semibold text-slate-700 mt-0.5">{{ $order->paid_at->format('d M Y, H:i') }}</p>
                </div>
            @endif

            @if($order->midtrans_transaction_id)
                <div>
                    <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">ID Transaksi Midtrans:</span>
                    <p class="font-mono text-slate-600 text-[11px] mt-0.5">{{ $order->midtrans_transaction_id }}</p>
                </div>
            @endif

            @if($order->payment_status !== 'LUNAS' && $order->status !== 'cancelled')
                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <p class="text-[10px] text-slate-400 leading-normal">
                        Pembayaran diperbarui otomatis secara real-time via webhook Midtrans. Gunakan tombol di bawah jika perlu verifikasi manual:
                    </p>
                    <form action="{{ route('admin.payments.verify', $order->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full py-2 px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition-all shadow-sm">
                            <i class="fa-solid fa-check mr-1.5 text-xs"></i> Verifikasi Manual Lunas
                        </button>
                    </form>
                </div>
            @endif
        </div>

    </div>
</div>
@endsection
