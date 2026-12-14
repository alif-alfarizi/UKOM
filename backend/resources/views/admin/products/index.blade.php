@extends('layouts.admin')

@section('title', 'Katalog Produk')
@section('page-title', 'Katalog & Manajemen Produk')
@section('page-subtitle', 'Kelola seluruh katalog sepatu sepak bola, futsal, dan jersey SportShop')

@section('content')
<div class="bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden mb-8">
    
    <!-- Header Toolbar: Search & Filters -->
    <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-slate-50/50">
        <!-- Search & Filter Form -->
        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
            <!-- Search Input -->
            <div class="relative flex-1 min-w-[220px]">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama sepatu, merek, jersey..."
                    class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 bg-white font-medium transition-all">
            </div>

            <!-- Category Filter Dropdown -->
            <select name="category_id" onchange="this.form.submit()" class="py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 bg-white font-medium">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>

            <!-- Stock Filter Dropdown -->
            <select name="stock_status" onchange="this.form.submit()" class="py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 bg-white font-medium">
                <option value="">Semua Status Stok</option>
                <option value="low" {{ request('stock_status') == 'low' ? 'selected' : '' }}>Stok Menipis (&le; 10)</option>
                <option value="out" {{ request('stock_status') == 'out' ? 'selected' : '' }}>Stok Habis (0)</option>
            </select>

            <!-- Action Buttons -->
            <button type="submit" class="py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-sm">
                Filter
            </button>
            
            @if(request()->hasAny(['q', 'category_id', 'stock_status']))
                <a href="{{ route('admin.products.index') }}" class="py-2.5 px-3 bg-slate-200/80 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition-colors">
                    Reset
                </a>
            @endif
        </form>

        <!-- Tambah Produk Button -->
        <a href="{{ route('admin.products.create') }}" class="inline-flex items-center justify-center space-x-2 py-2.5 px-5 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-xs font-bold shadow-md shadow-brand-600/25 transition-all active:scale-[0.98] flex-shrink-0">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Produk Baru</span>
        </a>
    </div>

    <!-- Products Data Table -->
    <div class="table-container">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                    <th class="py-3 px-4">Info Produk</th>
                    <th class="py-3 px-4">Kategori</th>
                    <th class="py-3 px-4">Harga & Diskon</th>
                    <th class="py-3 px-4">Ketersediaan Stok</th>
                    <th class="py-3 px-4">Ukuran / Varian</th>
                    <th class="py-3 px-4">Badge</th>
                    <th class="py-3 px-4 text-center">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs font-medium">
                @forelse($products as $product)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <!-- Product Main Info -->
                        <td class="py-3.5 px-4">
                            <div class="flex items-center space-x-3">
                                <img src="{{ $product->image_url ?: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80' }}"
                                     alt="{{ $product->name }}"
                                     class="w-12 h-12 rounded-xl object-cover border border-slate-200 flex-shrink-0 bg-slate-100 shadow-sm"
                                     loading="lazy"
                                     onerror="this.src='https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80'">
                                <div class="max-w-[240px]">
                                    <span class="font-bold text-slate-900 block leading-tight">{{ $product->name }}</span>
                                    <span class="text-[10px] text-slate-400 font-medium block mt-0.5">
                                        <strong class="text-slate-600 uppercase">{{ $product->brand }}</strong> • {{ $product->colors ?: 'Standar' }}
                                    </span>
                                    @if($product->field_type)
                                        <span class="inline-block text-[9px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200 mt-1">
                                            {{ $product->field_type }}
                                        </span>
                                    @elseif($product->club_team)
                                        <span class="inline-block text-[9px] font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200 mt-1">
                                            {{ $product->club_team }} ({{ $product->season }})
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <!-- Category -->
                        <td class="py-3.5 px-4">
                            <span class="font-semibold text-slate-700 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200/80 text-[11px]">
                                {{ $product->categoryRelation?->name ?? 'Uncategorized' }}
                            </span>
                        </td>

                        <!-- Price & Discount -->
                        <td class="py-3.5 px-4">
                            @if($product->sale_price)
                                <span class="font-black text-brand-700 block text-sm tracking-tight">
                                    Rp {{ number_format($product->sale_price, 0, ',', '.') }}
                                </span>
                                <div class="flex items-center space-x-1.5 mt-0.5">
                                    <span class="line-through text-slate-400 text-[11px]">
                                        Rp {{ number_format($product->price, 0, ',', '.') }}
                                    </span>
                                    <span class="bg-rose-100 text-rose-700 text-[10px] font-bold px-1.5 py-0.2 rounded border border-rose-200">
                                        -{{ $product->discount_percent }}%
                                    </span>
                                </div>
                            @else
                                <span class="font-black text-slate-900 block text-sm tracking-tight">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </span>
                            @endif
                        </td>

                        <!-- Stock Level -->
                        <td class="py-3.5 px-4">
                            @if($product->stock <= 0)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Habis (0)
                                </span>
                            @elseif($product->stock <= 10)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span> Sisa {{ $product->stock }} unit
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> {{ $product->stock }} unit
                                </span>
                            @endif
                        </td>

                        <!-- Sizes -->
                        <td class="py-3.5 px-4">
                            <div class="flex flex-wrap gap-1 max-w-[160px]">
                                @if(is_array($product->sizes) && count($product->sizes) > 0)
                                    @foreach(array_slice($product->sizes, 0, 5) as $sz)
                                        <span class="bg-slate-100 text-slate-700 border border-slate-200 text-[10px] px-1.5 py-0.5 rounded font-mono font-bold">{{ $sz }}</span>
                                    @endforeach
                                    @if(count($product->sizes) > 5)
                                        <span class="text-slate-400 text-[10px] font-semibold self-center">+{{ count($product->sizes) - 5 }}</span>
                                    @endif
                                @else
                                    <span class="text-slate-400 text-[11px]">-</span>
                                @endif
                            </div>
                        </td>

                        <!-- Feature Badges -->
                        <td class="py-3.5 px-4">
                            <div class="flex flex-col gap-1 items-start">
                                @if($product->is_featured)
                                    <span class="bg-purple-50 text-purple-700 border border-purple-200 text-[9px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">
                                        <i class="fa-solid fa-star text-[8px] mr-1"></i> Featured
                                    </span>
                                @endif
                                @if($product->is_new)
                                    <span class="bg-sky-50 text-sky-700 border border-sky-200 text-[9px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">
                                        <i class="fa-solid fa-sparkles text-[8px] mr-1"></i> New Arrival
                                    </span>
                                @endif
                                @if(!$product->is_featured && !$product->is_new)
                                    <span class="text-slate-400 text-[10px] italic">Reguler</span>
                                @endif
                            </div>
                        </td>

                        <!-- Actions -->
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex items-center space-x-1.5">
                                <a href="{{ route('admin.products.edit', $product->id) }}" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-brand-600 hover:text-white text-slate-700 flex items-center justify-center transition-colors shadow-sm" title="Edit Produk">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </a>
                                <button
                                    type="button"
                                    data-delete-product
                                    data-delete-url="{{ route('admin.products.destroy', $product->id) }}"
                                    data-product-name="{{ $product->name }}"
                                    aria-label="Hapus produk {{ $product->name }}"
                                    aria-haspopup="dialog"
                                    aria-controls="deleteModal"
                                    class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 hover:text-white hover:shadow-md text-rose-600 flex items-center justify-center transition-all duration-150 shadow-sm"
                                    title="Hapus Produk"
                                >
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-16 text-center text-slate-400">
                            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-box-open text-2xl"></i>
                            </div>
                            <p class="font-bold text-slate-700 text-sm">Tidak ada produk yang cocok</p>
                            <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau ubah filter kategori/stok.</p>
                            @if(request()->hasAny(['q', 'category_id', 'stock_status']))
                                <a href="{{ route('admin.products.index') }}" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors">
                                    <i class="fa-solid fa-rotate-left text-xs"></i>
                                    <span>Reset Semua Filter</span>
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/50">
        {{ $products->links() }}
    </div>
</div>

<!-- Modal Konfirmasi Hapus Produk -->
<div id="deleteModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="deleteModalTitle" aria-describedby="deleteModalText" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 text-center shadow-2xl border border-slate-100 animate-modal-pop">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-2xl mx-auto mb-4 shadow-sm">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 id="deleteModalTitle" class="text-base font-bold text-slate-900 mb-1">Hapus Produk Ini?</h3>
        <p class="text-xs text-slate-500 mb-6 leading-relaxed" id="deleteModalText">
            Produk akan dihapus permanen dari basis data SportShop dan tidak dapat dikembalikan.
        </p>
        
        <form id="deleteForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="grid grid-cols-2 gap-3">
                <button id="deleteCancel" type="button" class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-colors">
                    Batal
                </button>
                <button id="deleteSubmit" type="submit" class="inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-rose-600 hover:bg-rose-700 disabled:opacity-70 disabled:cursor-not-allowed text-white font-bold text-xs rounded-xl shadow-md shadow-rose-600/30 transition-colors">
                    <span id="deleteSubmitLabel">Hapus Produk</span>
                    <i id="deleteSpinner" class="fa-solid fa-spinner fa-spin hidden" aria-hidden="true"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (() => {
        const modal = document.getElementById('deleteModal');
        const form = document.getElementById('deleteForm');
        const cancelButton = document.getElementById('deleteCancel');
        const submitButton = document.getElementById('deleteSubmit');
        const submitLabel = document.getElementById('deleteSubmitLabel');
        const spinner = document.getElementById('deleteSpinner');
        let lastTrigger = null;

        function closeDeleteModal() {
            if (submitButton.disabled) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            modal.setAttribute('aria-hidden', 'true');
            form.reset();
            if (lastTrigger) lastTrigger.focus();
        }

        document.querySelectorAll('[data-delete-product]').forEach((button) => {
            button.addEventListener('click', () => {
                lastTrigger = button;
                form.action = button.dataset.deleteUrl;
                document.getElementById('deleteModalText').textContent =
                    `Apakah Anda yakin ingin menghapus produk "${button.dataset.productName}"? Produk yang dihapus tidak dapat dikembalikan.`;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
                cancelButton.focus();
            });
        });

        cancelButton.addEventListener('click', closeDeleteModal);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeDeleteModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeDeleteModal();
            }
        });
        form.addEventListener('submit', () => {
            submitButton.disabled = true;
            cancelButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            spinner.classList.remove('hidden');
            submitLabel.textContent = 'Menghapus...';
        });
    })();
</script>
@endsection
