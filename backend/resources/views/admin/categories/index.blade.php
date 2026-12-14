@extends('layouts.admin')

@section('title', 'Kategori Produk')
@section('page-title', 'Kategori Produk')
@section('page-subtitle', 'Kelola pengelompokan produk SportShop (Sepatu, Jersey, Aksesoris, dsb)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    
    <!-- Form Tambah Kategori Baru (1 Kolom) -->
    <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 shadow-card h-fit">
        <div class="flex items-center space-x-2.5 pb-4 mb-4 border-b border-slate-100">
            <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                <i class="fa-solid fa-plus-circle text-sm"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900 text-sm">Tambah Kategori</h3>
                <p class="text-[11px] text-slate-400">Buat klasifikasi produk baru</p>
            </div>
        </div>

        <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-4 text-xs font-medium" id="addCategoryForm">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Nama Kategori <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" required placeholder="Contoh: Sepatu Futsal / Jersey Tim"
                       class="admin-input font-semibold">
                @error('name') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Tipe / Kelompok Kategori <span class="text-rose-500">*</span>
                </label>
                <select name="type" required class="admin-input font-semibold">
                    <option value="shoes">shoes (Koleksi Sepatu Olahraga)</option>
                    <option value="jersey">jersey (Koleksi Jersey & Apparel)</option>
                    <option value="accessories">accessories (Koleksi Aksesoris & Perlengkapan)</option>
                </select>
                @error('type') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    URL Banner / Ikon Kategori
                </label>
                <input type="url" name="image_url" placeholder="https://images.unsplash.com/photo-..."
                       class="admin-input">
                <span class="text-[10px] text-slate-400 mt-1 block">Tautan gambar ilustrasi kategori (opsional).</span>
            </div>

            <button type="submit" class="w-full py-2.5 px-4 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-xl shadow-md shadow-brand-600/25 transition-all flex items-center justify-center space-x-2 active:scale-[0.98]">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Simpan Kategori Baru</span>
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Kategori (2 Kolom) -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-[#E2E8E2] shadow-card overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-tags text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Daftar Kategori Tersedia</h3>
                    <p class="text-[11px] text-slate-400">Total {{ count($categories) }} kategori aktif</p>
                </div>
            </div>
            <span class="text-xs font-bold text-brand-700 bg-brand-50 border border-brand-200/60 px-3 py-1 rounded-full">
                {{ count($categories) }} Kategori
            </span>
        </div>

        <div class="table-container">
            <table class="w-full text-left border-collapse text-xs font-medium">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">Slug URL</th>
                        <th class="py-3 px-4">Tipe Produk</th>
                        <th class="py-3 px-4 text-center">Jumlah Produk</th>
                        <th class="py-3 px-4 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categories as $cat)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center space-x-3">
                                    @if($cat->image_url)
                                        <img src="{{ $cat->image_url }}" alt="{{ $cat->name }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200 bg-slate-50 shadow-sm" onerror="this.style.display='none'">
                                    @else
                                        <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center font-bold border border-brand-100">
                                            <i class="fa-solid fa-tag text-xs"></i>
                                        </div>
                                    @endif
                                    <span class="font-bold text-slate-900 text-sm">{{ $cat->name }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-500 text-[11px]">
                                {{ $cat->slug }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($cat->type === 'shoes')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        <i class="fa-solid fa-shoe-prints mr-1 text-[9px]"></i> Sepatu
                                    </span>
                                @elseif($cat->type === 'jersey')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                        <i class="fa-solid fa-shirt mr-1 text-[9px]"></i> Jersey
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-50 text-purple-800 border border-purple-200">
                                        <i class="fa-solid fa-futbol mr-1 text-[9px]"></i> {{ $cat->type }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-800">
                                <span class="bg-slate-100 border border-slate-200 text-slate-800 px-2.5 py-0.5 rounded-full text-[11px]">
                                    {{ $cat->products_count }} produk
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center space-x-1.5">
                                    <!-- Edit Button -->
                                    <button type="button" onclick="openEditCategoryModal({{ $cat->id }}, '{{ addslashes($cat->name) }}', '{{ $cat->type }}', '{{ addslashes($cat->image_url ?? '') }}')" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-brand-600 hover:text-white text-slate-700 flex items-center justify-center transition-colors shadow-sm" title="Edit Kategori">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                    <!-- Delete Button -->
                                    <button type="button" onclick="confirmDeleteCategory({{ $cat->id }}, '{{ addslashes($cat->name) }}', {{ $cat->products_count }})" class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-600 flex items-center justify-center transition-colors shadow-sm" title="Hapus Kategori">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-tags text-3xl mb-2 text-slate-300 block"></i>
                                Belum ada kategori yang dibuat. Gunakan form di sebelah kiri untuk menambah kategori baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div id="editCategoryModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 animate-modal-pop">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-900 flex items-center">
                <i class="fa-solid fa-pen-to-square text-brand-600 mr-2"></i> Edit Kategori
            </h3>
            <button type="button" onclick="closeEditCategoryModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        
        <form id="editCategoryForm" method="POST" action="" class="space-y-4 text-xs font-medium">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Kategori</label>
                <input type="text" id="editName" name="name" required class="admin-input">
            </div>
            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tipe Kategori</label>
                <select id="editType" name="type" required class="admin-input">
                    <option value="shoes">shoes (Sepatu)</option>
                    <option value="jersey">jersey (Jersey)</option>
                    <option value="accessories">accessories (Aksesoris)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">URL Banner / Gambar</label>
                <input type="url" id="editImageUrl" name="image_url" class="admin-input">
            </div>

            <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeEditCategoryModal()" class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-colors">
                    Batal
                </button>
                <button type="submit" class="py-2.5 px-4 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-xl shadow-md shadow-brand-600/30 transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus Kategori -->
<div id="deleteCategoryModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 text-center shadow-2xl border border-slate-100 animate-modal-pop">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-2xl mx-auto mb-4">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 class="text-base font-bold text-slate-900 mb-1">Hapus Kategori?</h3>
        <p class="text-xs text-slate-500 mb-6 leading-relaxed" id="deleteCategoryText"></p>
        
        <form id="deleteCategoryForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="grid grid-cols-2 gap-3">
                <button type="button" onclick="closeDeleteCategoryModal()" class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-colors">
                    Batal
                </button>
                <button type="submit" id="btnConfirmDeleteCat" class="py-2.5 px-4 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow-md shadow-rose-600/30 transition-colors">
                    Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditCategoryModal(id, name, type, img) {
        const form = document.getElementById('editCategoryForm');
        form.action = `/admin/categories/${id}`;
        document.getElementById('editName').value = name;
        document.getElementById('editType').value = type;
        document.getElementById('editImageUrl').value = img;
        document.getElementById('editCategoryModal').classList.remove('hidden');
    }

    function closeEditCategoryModal() {
        document.getElementById('editCategoryModal').classList.add('hidden');
    }

    function confirmDeleteCategory(id, name, productCount) {
        const form = document.getElementById('deleteCategoryForm');
        const text = document.getElementById('deleteCategoryText');
        const btn = document.getElementById('btnConfirmDeleteCat');

        form.action = `/admin/categories/${id}`;
        if (productCount > 0) {
            text.innerHTML = `<span class="text-rose-600 font-bold block mb-1">Peringatan Keterkaitan:</span> Kategori "<strong>${name}</strong>" masih memiliki <strong>${productCount} produk</strong> terkait. Hapus atau pindahkan produk tersebut terlebih dahulu.`;
            btn.disabled = true;
            btn.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            text.innerText = `Apakah Anda yakin ingin menghapus kategori "${name}"?`;
            btn.disabled = false;
            btn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
        document.getElementById('deleteCategoryModal').classList.remove('hidden');
    }

    function closeDeleteCategoryModal() {
        document.getElementById('deleteCategoryModal').classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeEditCategoryModal();
            closeDeleteCategoryModal();
        }
    });
</script>
@endsection
