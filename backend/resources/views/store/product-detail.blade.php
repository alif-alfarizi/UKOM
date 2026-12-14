<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $product->name }} — SportShop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-[#EEF4ED] text-slate-900">
    <main class="min-h-screen max-w-md mx-auto bg-[#F6FBF4] pb-8">
        <header class="sticky top-0 z-20 flex items-center justify-between px-4 py-3 bg-white/95 border-b border-slate-200">
            <a href="{{ route('store.index') }}" class="w-9 h-9 rounded-full border border-slate-200 flex items-center justify-center text-[#005430]" aria-label="Kembali ke katalog">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <span class="font-bold text-sm">Detail Produk</span>
            <span class="w-9"></span>
        </header>

        <div class="p-4 space-y-5">
            <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="aspect-square bg-white flex items-center justify-center p-4">
                    <img src="{{ $product->image_url ?: 'https://placehold.co/800x800/ffffff/005430?text=Sepatu+SportShop' }}"
                         alt="{{ $product->name }}"
                         class="w-full h-full object-contain"
                         onerror="this.src='https://placehold.co/800x800/ffffff/005430?text=Sepatu+SportShop'">
                </div>
                @if($product->images->count() > 1)
                    <div class="flex gap-2 p-3 border-t border-slate-100">
                        @foreach($product->images as $image)
                            <img src="{{ $image->image_url }}" alt="{{ $product->name }}" class="w-16 h-16 rounded-lg border border-slate-200 bg-white object-contain">
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="space-y-2">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#005430]">
                        {{ $product->brand }} • {{ $product->categoryRelation?->name }}
                    </span>
                    <span class="text-[10px] font-bold px-2 py-1 rounded-full {{ $product->stock > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                        {{ $product->stock > 0 ? 'Tersedia · ' . $product->stock . ' unit' : 'Stok habis' }}
                    </span>
                </div>
                <h1 class="text-xl font-black leading-tight">{{ $product->name }}</h1>
                @if($product->sale_price)
                    <div class="flex items-baseline gap-2">
                        <span class="text-xl font-black text-[#005430]">Rp {{ number_format($product->sale_price, 0, ',', '.') }}</span>
                        <span class="text-sm text-slate-400 line-through">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                        <span class="text-[10px] font-bold text-rose-600">-{{ $product->discount_percent }}%</span>
                    </div>
                @else
                    <span class="text-xl font-black text-[#005430]">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                @endif
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 p-4 space-y-4">
                @if(!empty($product->sizes))
                    <div>
                        <h2 class="text-xs font-bold mb-2">Pilih Ukuran</h2>
                        <div class="flex flex-wrap gap-2">
                            @foreach($product->sizes as $size)
                                <button type="button" class="size-option min-w-11 h-10 px-3 rounded-lg border border-slate-200 text-xs font-bold hover:border-[#005430] hover:text-[#005430]" data-size="{{ $size }}">{{ $size }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(!empty($product->colors))
                    <div>
                        <h2 class="text-xs font-bold mb-2">Pilihan Warna</h2>
                        <p class="text-xs text-slate-600">{{ $product->colors }}</p>
                    </div>
                @endif

                @if($product->stock <= 0)
                    <button type="button" disabled class="w-full py-3 rounded-xl bg-slate-200 text-slate-500 text-xs font-bold">Stok Tidak Tersedia</button>
                @else
                    <button type="button" onclick="document.getElementById('detailNotice').classList.remove('hidden')" class="w-full py-3 rounded-xl bg-[#005430] text-white text-xs font-bold">
                        Tambah ke Keranjang
                    </button>
                @endif
                <p id="detailNotice" class="hidden text-center text-[11px] font-bold text-[#005430]">Silakan lakukan pemesanan dari aplikasi SportShop.</p>
            </section>

            <section class="space-y-3">
                <h2 class="text-sm font-black">Deskripsi Produk</h2>
                <p class="text-xs leading-relaxed text-slate-600">{{ $product->description ?: 'Deskripsi belum tersedia.' }}</p>
                <div class="grid grid-cols-2 gap-2 text-[11px]">
                    @if($product->material)<div class="rounded-xl border border-slate-200 bg-white p-3"><span class="block text-slate-400">Material</span><strong>{{ $product->material }}</strong></div>@endif
                    @if($product->technology)<div class="rounded-xl border border-slate-200 bg-white p-3"><span class="block text-slate-400">Teknologi</span><strong>{{ $product->technology }}</strong></div>@endif
                    @if($product->field_type)<div class="rounded-xl border border-slate-200 bg-white p-3"><span class="block text-slate-400">Tipe Lapangan</span><strong>{{ $product->field_type }}</strong></div>@endif
                    @if($product->weight_gram)<div class="rounded-xl border border-slate-200 bg-white p-3"><span class="block text-slate-400">Bobot</span><strong>{{ $product->weight_gram }} gram</strong></div>@endif
                </div>
                <p class="text-[10px] text-slate-400">Produk ini merupakan data awal katalog. Harga, stok, warna, dan spesifikasi perlu diverifikasi sebelum dijadikan penawaran komersial.</p>
            </section>
        </div>
    </main>
    <script>
        document.querySelectorAll('.size-option').forEach((button) => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.size-option').forEach((item) => item.classList.remove('bg-[#005430]', 'text-white', 'border-[#005430]'));
                button.classList.add('bg-[#005430]', 'text-white', 'border-[#005430]');
            });
        });
    </script>
</body>
</html>
