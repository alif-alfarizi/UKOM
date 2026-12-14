@extends('layouts.admin')

@section('title', 'Manajemen Pembayaran')
@section('page-title', 'Verifikasi & Log Pembayaran')
@section('page-subtitle', 'Pantau status pembayaran Midtrans dan lakukan verifikasi manual bila diperlukan')

@section('content')
<div class="bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden mb-8">
    
    <!-- Filter Tabs Header -->
    <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/50">
        <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold">
            <a href="{{ route('admin.payments.index') }}" class="px-3 py-2 rounded-xl transition-all {{ !request('payment_status') ? 'bg-brand-600 text-white shadow-sm ring-1 ring-emerald-500/30' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Semua Pembayaran
            </a>
            <a href="{{ route('admin.payments.index', ['payment_status' => 'MENUNGGU PEMBAYARAN']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('payment_status') === 'MENUNGGU PEMBAYARAN' ? 'bg-amber-500 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Menunggu Pembayaran
            </a>
            <a href="{{ route('admin.payments.index', ['payment_status' => 'LUNAS']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('payment_status') === 'LUNAS' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Lunas (Midtrans)
            </a>
            <a href="{{ route('admin.payments.index', ['payment_status' => 'DIPERIKSA']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('payment_status') === 'DIPERIKSA' ? 'bg-orange-500 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Diperiksa Fraud
            </a>
            <a href="{{ route('admin.payments.index', ['payment_status' => 'GAGAL']) }}" class="px-3 py-2 rounded-xl transition-all {{ request('payment_status') === 'GAGAL' ? 'bg-rose-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Gagal / Batal
            </a>
        </div>
    </div>

    <!-- Payments Data Table -->
    <div class="table-container">
        <table class="w-full text-left border-collapse text-xs font-medium">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                    <th class="py-3 px-4">No. Pesanan</th>
                    <th class="py-3 px-4">Nama Pelanggan</th>
                    <th class="py-3 px-4">Metode Bayar</th>
                    <th class="py-3 px-4">Nominal Tagihan</th>
                    <th class="py-3 px-4">Status Pembayaran</th>
                    <th class="py-3 px-4">Waktu Bayar</th>
                    <th class="py-3 px-4 text-center">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($payments as $p)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                            <a href="{{ route('admin.orders.show', $p->id) }}" class="hover:text-brand-600 transition-colors">
                                {{ $p->order_number }}
                            </a>
                            <span class="block text-[10px] text-slate-400 font-sans font-normal mt-0.5">
                                {{ $p->created_at->format('d M Y, H:i') }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-bold text-slate-800 block text-xs">{{ $p->shipping_name ?? $p->user?->name ?? 'Pelanggan' }}</span>
                            <span class="text-[10px] text-slate-400 font-mono">{{ $p->shipping_phone }}</span>
                        </td>
                        <td class="py-3.5 px-4 font-semibold text-slate-700">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-slate-100 border border-slate-200 text-[11px]">
                                <i class="fa-solid fa-receipt text-brand-600 text-[10px]"></i>
                                {{ $p->midtrans_payment_type ?? $p->payment_method }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 font-black text-slate-900 text-sm tracking-tight">
                            Rp {{ number_format($p->total, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4">
                            @php $ps = $p->payment_status; @endphp
                            @if($ps === 'LUNAS')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check mr-1.5 text-emerald-600 text-[9px]"></i> LUNAS
                                </span>
                            @elseif($ps === 'DIPERIKSA')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-orange-50 text-orange-800 border border-orange-200 animate-pulse">
                                    <i class="fa-solid fa-magnifying-glass mr-1.5 text-orange-600 text-[9px]"></i> DIPERIKSA FRAUD
                                </span>
                            @elseif(in_array($ps, ['GAGAL', 'DIBATALKAN', 'KEDALUWARSA']))
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                    <i class="fa-solid fa-circle-xmark mr-1.5 text-rose-600 text-[9px]"></i> {{ $ps }}
                                </span>
                            @elseif($ps === 'MENUNGGU PEMBAYARAN DI TEMPAT')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                    <i class="fa-solid fa-motorcycle mr-1.5 text-blue-600 text-[9px]"></i> COD
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 animate-pulse">
                                    <i class="fa-solid fa-clock mr-1.5 text-amber-600 text-[9px]"></i> {{ $ps }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-500 font-mono text-[11px]">
                            {{ $p->paid_at ? $p->paid_at->format('d M Y, H:i') : '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($p->payment_status !== 'LUNAS' && $p->status !== 'cancelled')
                                <div class="inline-flex items-center space-x-1.5">
                                    <form action="{{ route('admin.payments.verify', $p->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="py-1 px-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-[11px] shadow-sm transition-all" title="Verifikasi Manual Lunas">
                                            <i class="fa-solid fa-check mr-1"></i> Verifikasi
                                        </button>
                                    </form>
                                    <button type="button" onclick="openRejectModal({{ $p->id }}, '{{ $p->order_number }}')" class="py-1 px-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-bold text-[11px] border border-rose-200 transition-all" title="Tolak Pembayaran">
                                        <i class="fa-solid fa-xmark mr-1"></i> Tolak
                                    </button>
                                </div>
                            @else
                                <span class="text-[11px] text-slate-400 italic">
                                    {{ $p->payment_status === 'LUNAS' ? 'Otomatis Midtrans' : 'Selesai' }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-16 text-center text-slate-400">
                            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-credit-card text-2xl"></i>
                            </div>
                            <p class="font-bold text-slate-700 text-sm">Tidak ada transaksi pembayaran</p>
                            <p class="text-xs text-slate-400 mt-1">Status pembayaran dari pelanggan akan otomatis tercatat di sini.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
        {{ $payments->links() }}
    </div>
</div>

<!-- Modal Tolak Pembayaran -->
<div id="rejectModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 animate-modal-pop">
        <div class="flex items-center space-x-2.5 pb-3 mb-3 border-b border-slate-100 text-rose-600">
            <div class="w-9 h-9 rounded-xl bg-rose-100 flex items-center justify-center font-bold">
                <i class="fa-solid fa-circle-xmark text-lg"></i>
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-900">Tolak Pembayaran</h3>
                <p class="text-[10px] text-slate-400">Batalkan pesanan dan kembalikan stok</p>
            </div>
        </div>
        
        <p class="text-xs text-slate-600 mb-4 leading-relaxed bg-rose-50 p-3 rounded-xl border border-rose-200" id="rejectModalDesc"></p>

        <form id="rejectForm" method="POST" action="" class="space-y-4 text-xs font-medium">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Alasan Penolakan <span class="text-rose-500">*</span>
                </label>
                <textarea name="reason" rows="3" required placeholder="Contoh: Bukti transfer tidak valid / pembayaran dibatalkan oleh pengguna..."
                          class="admin-input"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
                <button type="button" onclick="closeRejectModal()" class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-colors">
                    Batal
                </button>
                <button type="submit" class="py-2.5 px-4 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl shadow-md shadow-rose-600/30 transition-colors">
                    Konfirmasi Tolak
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(id, orderNumber) {
        const form = document.getElementById('rejectForm');
        form.action = `/admin/payments/${id}/reject`;
        document.getElementById('rejectModalDesc').innerText = `Penolakan pembayaran untuk pesanan #${orderNumber} akan membatalkan status pesanan dan secara otomatis merestorasi stok produk ke etalase.`;
        document.getElementById('rejectModal').classList.remove('hidden');
    }

    function closeRejectModal() {
        document.getElementById('rejectModal').classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeRejectModal();
    });
</script>
@endsection
