@extends('layouts.admin')

@section('title', 'Edit Produk')
@section('page-title', 'Edit Produk: ' . $product->name)
@section('page-subtitle', 'Perbarui detail informasi, spesifikasi, harga, atau stok produk')

@section('content')
<div class="max-w-4xl mx-auto mb-8">
    
    <!-- Back Navigation -->
    <div class="mb-5">
        <a href="{{ route('admin.products.index') }}" class="text-xs font-bold text-slate-500 hover:text-brand-600 inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            <span>Kembali ke Katalog Produk</span>
        </a>
    </div>

    <form action="{{ route('admin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6" id="productEditForm">
        @csrf
        @method('PUT')

        <!-- Card 1: Informasi Dasar Produk -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 sm:p-7 shadow-card">
            <div class="flex items-center space-x-2.5 pb-4 mb-5 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-pen-to-square text-sm"></i>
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
                    <select name="category_id" required class="admin-input">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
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
                    <input type="text" name="brand" value="{{ old('brand', $product->brand) }}" required
                           class="admin-input">
                    @error('brand') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nama Lengkap Produk <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                           class="admin-input">
                    @error('name') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Harga Normal (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="priceInput" name="price" value="{{ old('price', $product->price) }}" required min="0"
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
                    <input type="number" id="salePriceInput" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" min="0"
                           class="admin-input font-bold" oninput="calculateDiscount()">
                    @error('sale_price') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Jumlah Stok (Unit) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" name="stock" value="{{ old('stock', $product->stock) }}" required min="0"
                           class="admin-input font-bold">
                    @error('stock') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Pilihan Warna Produk
                    </label>
                    <input type="text" name="colors" value="{{ old('colors', $product->colors) }}"
                           class="admin-input">
                </div>
            </div>

        </div>

        <!-- Card 2: Foto Produk -->
        <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 sm:p-7 shadow-card">
            <div class="flex items-center space-x-2.5 pb-4 mb-5 border-b border-slate-100">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-image text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Foto Produk</h3>
                    <p class="text-[11px] text-slate-400">URL tautan langsung atau berkas foto baru</p>
                </div>
            </div>

            @if($product->image_url)
                <div class="mb-4 flex items-center space-x-4 p-3.5 bg-slate-50 rounded-xl border border-slate-200">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-16 h-16 rounded-lg object-cover border border-slate-200 bg-white">
                    <div class="overflow-hidden">
                        <span class="text-xs font-bold text-slate-800 block">Foto Saat Ini:</span>
                        <a href="{{ $product->image_url }}" target="_blank" class="text-[11px] text-brand-600 hover:underline truncate max-w-md block font-mono">
                            {{ $product->image_url }}
                        </a>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs font-medium">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        URL Gambar (Direct Link / CDN)
                    </label>
                    <input type="url" id="imageUrlInput" name="image_url" value="{{ old('image_url', $product->image_url) }}"
                           class="admin-input" oninput="previewImageFromUrl(this.value)">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Ganti dengan Upload File Baru
                    </label>
                    <input type="file" id="imageFileInput" name="image_file" accept="image/*"
                           class="admin-input file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100"
                           onchange="previewImageFromFile(this)">
                </div>
            </div>

            @if($product->images->isNotEmpty())
                <div class="mt-4">
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-2">Galeri Foto Saat Ini</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($product->images as $galleryImage)
                            <div class="relative block" id="gallery-image-{{ $galleryImage->id }}">
                                <img src="{{ $galleryImage->image_url }}" alt="{{ $product->name }}"
                                     class="w-full h-24 rounded-xl object-cover border border-slate-200">
                                <button type="button"
                                        onclick="deleteGalleryImage('{{ route('admin.products.images.destroy', ['product' => $product->id, 'image' => $galleryImage->id]) }}')"
                                        class="absolute top-2 right-2 w-8 h-8 flex items-center justify-center rounded-lg bg-rose-600 hover:bg-rose-700 text-white shadow-md transition-colors"
                                        title="Hapus foto ini">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                                <span class="absolute bottom-2 right-2 bg-white rounded-md px-1.5 py-1 shadow">
                                    <input type="checkbox" name="delete_image_ids[]" value="{{ $galleryImage->id }}"
                                           aria-label="Hapus foto saat menyimpan">
                                </span>
                            </div>
                        @endforeach
                    </div>
                    <span class="text-[10px] text-slate-400 mt-2 block">Centang foto yang ingin dihapus.</span>
                </div>
            @endif

            <div class="mt-4">
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Tambah Foto Galeri (Bisa Pilih Lebih dari Satu)
                </label>
                <input type="file" name="image_files[]" accept="image/*" multiple
                       class="admin-input file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
            </div>

            <!-- Image Live Preview Box -->
            <div id="imagePreviewBox" class="mt-4 p-3 bg-slate-50 border border-slate-200 rounded-xl hidden items-center space-x-4">
                <img id="imagePreview" src="" alt="Preview Gambar" class="w-20 h-20 rounded-lg object-cover border border-slate-200 bg-white">
                <div>
                    <span class="text-xs font-bold text-slate-800 block">Preview Foto Baru</span>
                    <span class="text-[11px] text-slate-400">Gambar berhasil dipilih dan siap diperbarui.</span>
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
                    <p class="text-[11px] text-slate-400">Variasi ukuran dan informasi perlengkapan sepak bola/futsal</p>
                </div>
            </div>

            <div class="space-y-4 text-xs font-medium">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Daftar Ukuran Tersedia (Pisahkan dengan koma)
                    </label>
                    @php
                        $sizesVal = is_array($product->sizes) ? implode(', ', $product->sizes) : $product->sizes;
                    @endphp
                    <input type="text" id="sizesInput" name="sizes" value="{{ old('sizes', $sizesVal) }}" placeholder="Contoh: 39, 40, 41, 42"
                           class="admin-input font-mono">
                    <div class="flex flex-wrap gap-2 mt-2">
                        <button type="button" onclick="setSizePreset('38, 39, 40, 41, 42, 43, 44')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors">Preset Sepatu Dewasa (38-44)</button>
                        <button type="button" onclick="setSizePreset('33, 34, 35, 36, 37')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors">Preset Sepatu Anak (33-37)</button>
                        <button type="button" onclick="setSizePreset('S, M, L, XL, XXL')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors">Preset Jersey (S-XXL)</button>
                        <button type="button" onclick="setSizePreset('All Size')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-colors">All Size</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Tipe Lapangan (Khusus Sepatu)
                        </label>
                        <input type="text" name="field_type" value="{{ old('field_type', $product->field_type) }}" placeholder="Contoh: FG (Firm Ground) / IN (Indoor)"
                               class="admin-input">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Klub / Tim & Musim (Khusus Jersey)
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="club_team" value="{{ old('club_team', $product->club_team) }}" placeholder="Garuda United" class="admin-input">
                            <input type="text" name="season" value="{{ old('season', $product->season) }}" placeholder="2024/2025" class="admin-input">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Bahan Material
                        </label>
                        <input type="text" name="material" value="{{ old('material', $product->material) }}" placeholder="Contoh: Sintetis Microfiber"
                               class="admin-input">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Teknologi & Bobot
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <input type="text" name="technology" value="{{ old('technology', $product->technology) }}" placeholder="Teknologi" class="col-span-2 admin-input">
                            <input type="number" name="weight" value="{{ old('weight', $product->weight ?? 500) }}" placeholder="Gram" min="1" required class="admin-input">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Deskripsi Lengkap Produk
                    </label>
                    <textarea name="description" rows="3" placeholder="Tuliskan deskripsi detail..."
                              class="admin-input">{{ old('description', $product->description) }}</textarea>
                </div>

                <!-- Checkbox Badges -->
                <div class="flex flex-wrap items-center gap-6 pt-3 border-t border-slate-100">
                    <label class="flex items-center space-x-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="is_new" value="1" {{ old('is_new', $product->is_new) ? 'checked' : '' }} class="w-4 h-4 rounded text-brand-600 border-slate-300 focus:ring-brand-500">
                        <span class="font-bold text-slate-800">Tandai sebagai Produk Baru (New Arrival)</span>
                    </label>
                    <label class="flex items-center space-x-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }} class="w-4 h-4 rounded text-brand-600 border-slate-300 focus:ring-brand-500">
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
                <span>Simpan Perubahan Produk</span>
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

    function deleteGalleryImage(url) {
        if (!confirm('Hapus foto ini dari galeri produk?')) {
            return;
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;

        const method = document.createElement('input');
        method.type = 'hidden';
        method.name = '_method';
        method.value = 'DELETE';
        form.appendChild(method);

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = '{{ csrf_token() }}';
        form.appendChild(token);

        document.body.appendChild(form);
        form.submit();
    }

    // Initialize discount badge on load
    document.addEventListener('DOMContentLoaded', calculateDiscount);
</script>
@endsection
