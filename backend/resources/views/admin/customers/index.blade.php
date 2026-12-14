@extends('layouts.admin')

@section('title', 'Manajemen Pelanggan')
@section('page-title', 'Data Pelanggan SportShop')
@section('page-subtitle', 'Daftar pengguna terdaftar yang berbelanja melalui aplikasi Android dan web SportShop')

@section('content')
<div class="bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden mb-8">
    
    <!-- Header Search Bar -->
    <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
        <div class="flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                <i class="fa-solid fa-users text-sm"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900 text-sm">Pengguna Terdaftar</h3>
                <p class="text-[11px] text-slate-400">Total basis data akun pelanggan</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex items-center space-x-2">
            <div class="relative min-w-[220px]">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Nama / Email / Telepon..."
                    class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 bg-white font-medium">
            </div>
            <button type="submit" class="py-2 px-3.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-sm">
                Cari
            </button>
            @if(request('q'))
                <a href="{{ route('admin.customers.index') }}" class="py-2 px-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- Table Customers -->
    <div class="table-container">
        <table class="w-full text-left border-collapse text-xs font-medium">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                    <th class="py-3 px-4">Nama Pelanggan</th>
                    <th class="py-3 px-4">Alamat Email</th>
                    <th class="py-3 px-4">Nomor Kontak</th>
                    <th class="py-3 px-4 text-center">Total Belanja</th>
                    <th class="py-3 px-4">Tanggal Bergabung</th>
                    <th class="py-3 px-4 text-center">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($customers as $c)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3.5 px-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-brand-600 to-emerald-400 text-white font-bold flex items-center justify-center text-sm shadow-sm flex-shrink-0">
                                    {{ strtoupper(substr($c->name, 0, 1)) }}
                                </div>
                                <div>
                                    <span class="font-bold text-slate-900 block text-xs">{{ $c->name }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">ID: #{{ $c->id }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-700 text-[11px]">
                            {{ $c->email }}
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 font-mono">
                            {{ $c->phone ?: '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-center font-bold text-slate-900">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 text-[11px] border border-slate-200">
                                <i class="fa-solid fa-receipt text-[10px] text-brand-600"></i>
                                {{ $c->orders_count }} pesanan
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-slate-500 font-mono text-[11px]">
                            {{ $c->created_at->format('d M Y') }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <a href="{{ route('admin.customers.show', $c->id) }}" class="inline-flex items-center justify-center py-1.5 px-3 rounded-xl bg-slate-100 hover:bg-brand-600 hover:text-white text-slate-700 font-bold transition-all shadow-sm">
                                <i class="fa-solid fa-eye mr-1.5 text-[10px]"></i>
                                <span>Lihat Profil</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-16 text-center text-slate-400">
                            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-user-xmark text-2xl"></i>
                            </div>
                            <p class="font-bold text-slate-700 text-sm">Tidak ada pelanggan ditemukan</p>
                            <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian nama atau email.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
        {{ $customers->links() }}
    </div>
</div>
@endsection
