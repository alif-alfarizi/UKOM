@extends('layouts.admin')

@section('title', 'Manajemen Pengiriman')
@section('page-title', 'Pengiriman & Nomor Resi')
@section('page-subtitle', 'Kelola informasi logistik pengiriman kurir dan perbarui nomor resi paket pelanggan')

@section('content')
<div class="bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden mb-8">
    
    <!-- Filter Tabs & Search Bar Header -->
    <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-slate-50/50">
        <!-- Status Filter Tabs -->
        <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold">
            <a href="{{ route('admin.shipping.index') }}" class="px-3 py-2 rounded-xl transition-all {{ !request('status') ? 'bg-brand-600 text-white shadow-sm ring-1 ring-emerald-500/30' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Semua Kiriman
            </a>
            <a href="{{ route('admin.shipping.index', ['status' => 'processing']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('status') === 'processing' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Siap Kirim
            </a>
            <a href="{{ route('admin.shipping.index', ['status' => 'shipped']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('status') === 'shipped' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Dalam Perjalanan
            </a>
            <a href="{{ route('admin.shipping.index', ['status' => 'delivered']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('status') === 'delivered' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Tiba di Tujuan
            </a>
        </div>

        <!-- Search Form -->
        <form method="GET" action="{{ route('admin.shipping.index') }}" class="flex items-center space-x-2">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative min-w-[220px]">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Resi / Order / Penerima..."
                    class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 bg-white font-medium">
            </div>
            <button type="submit" class="py-2 px-3.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-sm">
                Cari
            </button>
            @if(request('q'))
                <a href="{{ route('admin.shipping.index', request('status') ? ['status' => request('status')] : []) }}" class="py-2 px-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- Shipping Table -->
    <div class="table-container">
        <table class="w-full text-left border-collapse text-xs font-medium">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                    <th class="py-3 px-4">No. Pesanan</th>
                    <th class="py-3 px-4">Penerima & Alamat</th>
                    <th class="py-3 px-4">Kurir Ekspedisi</th>
                    <th class="py-3 px-4">Nomor Resi</th>
                    <th class="py-3 px-4">Status Pengiriman</th>
                    <th class="py-3 px-4 text-center">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($shipments as $ship)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                            <a href="{{ route('admin.orders.show', $ship->id) }}" class="hover:text-brand-600 transition-colors">
                                {{ $ship->order_number }}
                            </a>
                            <span class="block text-[10px] text-slate-400 font-sans font-normal mt-0.5">
                                {{ $ship->created_at->format('d M Y') }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-bold text-slate-800 block text-xs">{{ $ship->shipping_name }}</span>
                            <span class="text-[10px] text-slate-400 font-mono">{{ $ship->shipping_phone }}</span>
                            <span class="text-[10px] text-slate-500 block truncate max-w-[240px] mt-0.5">
                                {{ $ship->shipping_address }}, {{ $ship->shipping_city }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 font-semibold text-slate-700">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-slate-100 border border-slate-200 text-[11px]">
                                <i class="fa-solid fa-truck-fast text-brand-600 text-[10px]"></i>
                                {{ $ship->courier }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 font-mono font-bold">
                            @if($ship->tracking_number)
                                <span class="text-brand-700 bg-brand-50 border border-brand-200/60 px-2 py-0.5 rounded text-[11px]">
                                    {{ $ship->tracking_number }}
                                </span>
                            @else
                                <span class="text-slate-400 italic text-[11px]">Belum Ada Resi</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($ship->status === 'delivered')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check mr-1.5 text-emerald-600 text-[9px]"></i> Terkirim / Selesai
                                </span>
                            @elseif($ship->status === 'shipped')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                    <i class="fa-solid fa-truck mr-1.5 text-indigo-600 text-[9px]"></i> Dalam Perjalanan
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                    <i class="fa-solid fa-box mr-1.5 text-blue-600 text-[9px]"></i> Siap Dikemas
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <button type="button" onclick="openShippingModal({{ $ship->id }}, '{{ $ship->order_number }}', '{{ addslashes($ship->courier) }}', '{{ addslashes($ship->tracking_number ?? '') }}', '{{ $ship->status }}')"
                                    class="py-1.5 px-3 bg-slate-100 hover:bg-brand-600 hover:text-white text-slate-700 font-bold rounded-xl text-[11px] transition-all shadow-sm">
                                <i class="fa-solid fa-pen-to-square mr-1"></i> Update Resi
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-16 text-center text-slate-400">
                            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-truck text-2xl"></i>
                            </div>
                            <p class="font-bold text-slate-700 text-sm">Tidak ada data pengiriman</p>
                            <p class="text-xs text-slate-400 mt-1">Gunakan kata kunci atau ubah tab status filter.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
        {{ $shipments->links() }}
    </div>
</div>

<!-- Modal Update Resi & Kurir -->
<div id="shippingModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 animate-modal-pop">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-truck-ramp-box text-brand-600 mr-2"></i> Update Pengiriman & Resi
                </h3>
                <p class="text-xs text-slate-400 mt-0.5" id="shippingModalOrderNum"></p>
            </div>
            <button type="button" onclick="closeShippingModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form id="shippingForm" method="POST" action="" class="space-y-4 text-xs font-medium">
            @csrf
            @method('PUT')
            
            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Kurir Ekspedisi <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="shipCourier" name="courier" required class="admin-input">
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Nomor Resi Pelacakan (Tracking ID) <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="shipTracking" name="tracking_number" required placeholder="Contoh: JNE1234567890" class="admin-input font-mono font-bold">
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Status Pengiriman <span class="text-rose-500">*</span>
                </label>
                <select id="shipStatus" name="status" required class="admin-input font-bold">
                    <option value="processing">Processing (Sedang Dikemas / Siap Kirim)</option>
                    <option value="shipped">Shipped (Dalam Pengiriman / Diserahkan ke Kurir)</option>
                    <option value="delivered">Delivered (Telah Diterima Pelanggan)</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeShippingModal()" class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-colors">
                    Batal
                </button>
                <button type="submit" class="py-2.5 px-4 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-xl shadow-md shadow-brand-600/30 transition-colors">
                    Simpan Resi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openShippingModal(id, orderNumber, courier, tracking, status) {
        const form = document.getElementById('shippingForm');
        form.action = `/admin/shipping/${id}`;
        document.getElementById('shippingModalOrderNum').innerText = `No. Pesanan: ${orderNumber}`;
        document.getElementById('shipCourier').value = courier;
        document.getElementById('shipTracking').value = tracking;
        document.getElementById('shipStatus').value = status;
        document.getElementById('shippingModal').classList.remove('hidden');
    }

    function closeShippingModal() {
        document.getElementById('shippingModal').classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeShippingModal();
    });
</script>
@endsection
