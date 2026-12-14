@extends('layouts.admin')

@section('title', 'Detail Pelanggan — ' . $customer->name)
@section('page-title', 'Profil Pelanggan: ' . $customer->name)
@section('page-subtitle', 'Informasi akun pengguna dan riwayat transaksi belanja di SportShop')

@section('content')
<div class="mb-5">
    <a href="{{ route('admin.customers.index') }}" class="text-xs font-bold text-slate-500 hover:text-brand-600 inline-flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        <span>Kembali ke Data Pelanggan</span>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    
    <!-- Customer Profile Summary Card (1 Kolom) -->
    <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 shadow-card h-fit space-y-5 text-xs font-medium">
        <div class="text-center pb-5 border-b border-slate-100">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-brand-700 via-brand-600 to-emerald-400 text-white font-extrabold text-2xl flex items-center justify-center mx-auto mb-3 shadow-lg shadow-brand-600/25">
                {{ strtoupper(substr($customer->name, 0, 1)) }}
            </div>
            <h3 class="text-base font-bold text-slate-900">{{ $customer->name }}</h3>
            <span class="text-slate-400 font-mono text-xs">{{ $customer->email }}</span>
        </div>

        <div class="space-y-3.5">
            <div>
                <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Nomor Telepon Kontak</span>
                <p class="font-bold text-slate-800 text-sm mt-0.5 font-mono">
                    <i class="fa-solid fa-phone text-xs mr-1 text-slate-400"></i> {{ $customer->phone ?: 'Belum diisi' }}
                </p>
            </div>
            <div>
                <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Tanggal Pendaftaran Akun</span>
                <p class="font-semibold text-slate-700 mt-0.5 font-mono">{{ $customer->created_at->format('d F Y, H:i') }}</p>
            </div>
            <div>
                <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Frekuensi Belanja</span>
                <p class="font-bold text-slate-900 text-sm mt-0.5">{{ $customer->orders->count() }} Transaksi Tercatat</p>
            </div>
            <div>
                <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Total Belanja Lunas</span>
                <p class="font-black text-brand-700 text-lg mt-0.5 tracking-tight">
                    Rp {{ number_format($totalSpent, 0, ',', '.') }}
                </p>
            </div>
            <div>
                <span class="text-slate-400 font-bold uppercase text-[10px] tracking-wider block">Item Wishlist Favorit</span>
                <p class="font-semibold text-slate-700 mt-0.5">
                    <i class="fa-solid fa-heart text-rose-500 mr-1 text-xs"></i>
                    {{ $customer->wishlists->count() }} Produk Tersimpan
                </p>
            </div>
        </div>
    </div>

    <!-- Customer Order History Table (2 Kolom) -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Riwayat Belanja Pelanggan</h3>
                    <p class="text-[11px] text-slate-400">Seluruh catatan transaksi pembelian akun ini</p>
                </div>
            </div>
            <span class="text-xs font-bold text-slate-700 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                {{ $customer->orders->count() }} Pesanan
            </span>
        </div>

        <div class="table-container">
            <table class="w-full text-left border-collapse text-xs font-medium">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                        <th class="py-3 px-4">No. Pesanan</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Total Biaya</th>
                        <th class="py-3 px-4">Status Pesanan</th>
                        <th class="py-3 px-4">Status Bayar</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customer->orders as $o)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                <a href="{{ route('admin.orders.show', $o->id) }}" class="hover:text-brand-600 transition-colors">
                                    {{ $o->order_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 font-mono text-[11px]">
                                {{ $o->created_at->format('d M Y') }}
                            </td>
                            <td class="py-3.5 px-4 font-black text-slate-900 text-sm tracking-tight">
                                Rp {{ number_format($o->total, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($o->status === 'delivered')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Selesai
                                    </span>
                                @elseif($o->status === 'processing')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-1.5"></span> Diproses
                                    </span>
                                @elseif($o->status === 'shipped')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 mr-1.5"></span> Dikirim
                                    </span>
                                @elseif($o->status === 'cancelled')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Dibatalkan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span> Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if(str_contains(strtoupper($o->payment_status), 'LUNAS'))
                                    <span class="text-emerald-700 font-bold text-[11px]">
                                        <i class="fa-solid fa-check text-[10px] mr-1"></i> {{ $o->payment_status }}
                                    </span>
                                @else
                                    <span class="text-amber-700 font-semibold text-[11px]">
                                        <i class="fa-solid fa-clock text-[10px] mr-1"></i> {{ $o->payment_status }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('admin.orders.show', $o->id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-slate-100 hover:bg-brand-600 hover:text-white text-slate-700 transition-colors shadow-sm" title="Lihat Detail Pesanan">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-receipt text-3xl mb-2 text-slate-300 block"></i>
                                Pelanggan ini belum pernah melakukan transaksi pesanan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
