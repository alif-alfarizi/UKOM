@extends('layouts.admin')

@section('title', 'Tambah Produk Baru')
@section('page-title', 'Tambah Produk Baru')
@section('page-subtitle', 'Tambahkan item sepatu atau jersey olahraga baru ke dalam katalog SportShop')

@section('content')
<div class="max-w-4xl mx-auto mb-8">
    
    <!-- Back Navigation -->
    <div class="mb-5">
        <a href="{{ route('admin.products.index') }}" class="text-xs font-bold text-slate-500 hover:text-brand-600 inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            <span>Kembali ke Katalog Produk</span>
        </a>
    </div>

    <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6" id="productForm">
        @csrf

        <!-- Card 1: Informasi Dasar Produk -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 sm:p-7 shadow-card">
            <div class="flex items-center space-x-2.5 pb-4 mb-5 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-circle-info text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Informasi Utama Produk</h3>
                    <p class="text-[11px] text-slate-400">Identitas nama, merek, kategori, dan harga</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs font-medium">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Kategori Produk <span class="text-rose-500">*</span>
                    </label>
                    <select name="category_id" id="categorySelect" required class="admin-input">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" data-type="{{ $cat->type }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }} ({{ $cat->type }})
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Merek / Brand <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="brand" value="{{ old('brand') }}" required placeholder="Contoh: Nike, Specs, Adidas, Ortuseight"
                           class="admin-input">
                    @error('brand') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nama Lengkap Produk <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Ortuseight Catalyst Legion V4 In / Nike Mercurial Superfly"
                           class="admin-input">
                    @error('name') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Harga Normal (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="priceInput" name="price" value="{{ old('price') }}" required min="0" placeholder="Contoh: 549000"
                           class="admin-input font-bold" oninput="calculateDiscount()">
                    @error('price') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block font-bold text-slate-700 uppercase tracking-wider">
                            Harga Diskon / Promo (Rp) <span class="text-slate-400 font-normal lowercase">(opsional)</span>
                        </label>
                        <span id="discountBadge" class="hidden text-[10px] font-bold px-2 py-0.5 rounded bg-rose-100 text-rose-700 border border-rose-200">
                            Diskon 0%
                        </span>
                    </div>
                    <input type="number" id="salePriceInput" name="sale_price" value="{{ old('sale_price') }}" min="0" placeholder="Contoh: 439000"
                           class="admin-input font-bold" oninput="calculateDiscount()">
                    <span class="text-[10px] text-slate-400 mt-1 block">Kosongkan jika produk tidak sedang diskon.</span>
                    @error('sale_price') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Jumlah Stok (Unit) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" name="stock" value="{{ old('stock', 25) }}" required min="0" placeholder="25"
                           class="admin-input font-bold">
                    @error('stock') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Pilihan Warna Produk
                    </label>
                    <input type="text" name="colors" value="{{ old('colors') }}" placeholder="Contoh: White / Silver / Volt"
                           class="admin-input">
                    <span class="text-[10px] text-slate-400 mt-1 block">Warna dominan atau kombinasi warna utama.</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Foto & Gambar Produk -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 sm:p-7 shadow-card">
            <div class="flex items-center space-x-2.5 pb-4 mb-5 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-image text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Foto Produk</h3>
                    <p class="text-[11px] text-slate-400">Gunakan link langsung (URL) atau unggah berkas gambar</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs font-medium">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        URL Gambar (Direct Link / CDN)
                    </label>
                    <input type="url" id="imageUrlInput" name="image_url" value="{{ old('image_url') }}" placeholder="https://..."
                           class="admin-input" oninput="previewImageFromUrl(this.value)">
                    <span class="text-[10px] text-slate-400 mt-1 block">Mendukung Unsplash, Cloudinary, atau CDN gambar langsung.</span>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Atau Unggah Gambar Lokal
                    </label>
                    <input type="file" id="imageFileInput" name="image_file" accept="image/*"
                           class="admin-input file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100"
                           onchange="previewImageFromFile(this)">
                    <span class="text-[10px] text-slate-400 mt-1 block">Foto utama. Format: JPG, PNG, WEBP (Maksimal 3MB).</span>
                </div>
            </div>

            <div class="mt-4">
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Foto Tambahan (Bisa Pilih Lebih dari Satu)
                </label>
                <input type="file" name="image_files[]" accept="image/*" multiple
                       class="admin-input file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
                <span class="text-[10px] text-slate-400 mt-1 block">Maksimal 10 foto tambahan, masing-masing 3MB.</span>
            </div>

            <!-- Image Live Preview Box -->
            <div id="imagePreviewBox" class="mt-4 p-3 bg-slate-50 border border-slate-200 rounded-xl hidden items-center space-x-4">
                <img id="imagePreview" src="" alt="Preview Gambar" class="w-20 h-20 rounded-lg object-cover border border-slate-200 bg-white">
                <div>
                    <span class="text-xs font-bold text-slate-800 block">Preview Foto Produk</span>
                    <span class="text-[11px] text-slate-400">Gambar berhasil dimuat dan siap ditampilkan.</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Variasi Ukuran & Spesifikasi Teknis -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 sm:p-7 shadow-card">
            <div class="flex items-center space-x-2.5 pb-4 mb-5 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-sliders text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Ukuran & Spesifikasi Teknis</h3>
                    <p class="text-[11px] text-slate-400">Opsi ukuran yang dapat dipilih pembeli serta detail teknis</p>
                </div>
            </div>

            <div class="space-y-4 text-xs font-medium">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Daftar Ukuran Tersedia (Pisahkan dengan koma)
                    </label>
                    <input type="text" id="sizesInput" name="sizes" value="{{ old('sizes', '39, 40, 41, 42, 43, 44') }}" placeholder="Contoh: 39, 40, 41, 42, 43"
                           class="admin-input font-mono">
                    <div class="flex flex-wrap gap-2 mt-2">
                        <button type="button" onclick="setSizePreset('38, 39, 40, 41, 42, 43, 44')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors">
                            Preset Sepatu Dewasa (38-44)
                        </button>
                        <button type="button" onclick="setSizePreset('33, 34, 35, 36, 37')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors">
                            Preset Sepatu Anak (33-37)
                        </button>
                        <button type="button" onclick="setSizePreset('S, M, L, XL, XXL')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors">
                            Preset Jersey (S-XXL)
                        </button>
                        <button type="button" onclick="setSizePreset('All Size')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors">
                            All Size
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Tipe Lapangan (Khusus Sepatu Bola/Futsal)
                        </label>
                        <input type="text" name="field_type" value="{{ old('field_type') }}" placeholder="Contoh: FG (Firm Ground) / IN (Indoor Futsal)"
                               class="admin-input">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Klub / Tim & Musim (Khusus Jersey)
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="club_team" value="{{ old('club_team') }}" placeholder="Garuda United" class="admin-input">
                            <input type="text" name="season" value="{{ old('season', '2024/2025') }}" placeholder="2024/2025" class="admin-input">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Bahan Material
                        </label>
                        <input type="text" name="material" value="{{ old('material') }}" placeholder="Contoh: Sintetis Microfiber, Phylon Midsole"
                               class="admin-input">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Teknologi & Bobot
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <input type="text" name="technology" value="{{ old('technology') }}" placeholder="Teknologi (QuickFit)" class="col-span-2 admin-input">
                            <input type="number" name="weight" value="{{ old('weight', 500) }}" placeholder="Gram (210)" min="1" required class="admin-input">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Deskripsi Lengkap Produk
                    </label>
                    <textarea name="description" rows="3" placeholder="Tuliskan detail fitur, keunggulan, serta panduan ukuran sepatu atau jersey..."
                              class="admin-input">{{ old('description') }}</textarea>
                </div>

                <!-- Checkbox Badges -->
                <div class="flex flex-wrap items-center gap-6 pt-3 border-t border-slate-100">
                    <label class="flex items-center space-x-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="is_new" value="1" {{ old('is_new', 1) ? 'checked' : '' }} class="w-4 h-4 rounded text-brand-600 border-slate-300 focus:ring-brand-500">
                        <span class="font-bold text-slate-800">Tandai sebagai Produk Baru (New Arrival)</span>
                    </label>
                    <label class="flex items-center space-x-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }} class="w-4 h-4 rounded text-brand-600 border-slate-300 focus:ring-brand-500">
                        <span class="font-bold text-slate-800">Tandai sebagai Produk Unggulan (Featured)</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Form Action Buttons -->
        <div class="flex items-center justify-end space-x-3 pt-2">
            <a href="{{ route('admin.products.index') }}" class="py-2.5 px-5 rounded-xl border border-slate-300 hover:bg-slate-100 text-slate-700 font-bold text-xs transition-colors">
                Batal
            </a>
            <button type="submit" class="py-2.5 px-7 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-md shadow-brand-600/30 transition-all flex items-center space-x-2 active:scale-[0.98]">
                <i class="fa-solid fa-floppy-disk text-xs"></i>
                <span>Simpan Produk Baru</span>
            </button>
        </div>
    </form>
</div>

<script>
    function setSizePreset(val) {
        document.getElementById('sizesInput').value = val;
    }

    function calculateDiscount() {
        const price = parseFloat(document.getElementById('priceInput').value) || 0;
        const salePrice = parseFloat(document.getElementById('salePriceInput').value) || 0;
        const badge = document.getElementById('discountBadge');

        if (price > 0 && salePrice > 0 && salePrice < price) {
            const percent = Math.round(((price - salePrice) / price) * 100);
            badge.innerText = `Hemat ${percent}%`;
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    }

    function previewImageFromUrl(url) {
        const box = document.getElementById('imagePreviewBox');
        const img = document.getElementById('imagePreview');
        if (url && url.trim().length > 5) {
            img.src = url;
            box.classList.remove('hidden');
            box.classList.add('flex');
        } else {
            box.classList.add('hidden');
            box.classList.remove('flex');
        }
    }

    function previewImageFromFile(input) {
        const box = document.getElementById('imagePreviewBox');
        const img = document.getElementById('imagePreview');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                img.src = e.target.result;
                box.classList.remove('hidden');
                box.classList.add('flex');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
@endsection
