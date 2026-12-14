<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda — SportShop</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alata&family=Instrument+Sans:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Code+Pro:wght@600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Tailwind CSS with Complete Design System -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        globalThis.tailwind = globalThis.tailwind || {};
        globalThis.tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'accent': '#F26419',
                        'accent-hover': '#D9530E',
                        'light-primary': '#005430',
                        'light-on-primary': '#FFFFFF',
                        'light-primary-container': '#0D6E42',
                        'light-on-primary-container': '#97EDB6',
                        'light-secondary': '#A43D00',
                        'light-on-secondary': '#FFFFFF',
                        'light-secondary-container': '#FD6C22',
                        'light-on-secondary-container': '#591D00',
                        'light-background': '#F6FBF4',
                        'light-on-background': '#181D19',
                        'light-surface': '#F6FBF4',
                        'light-surface-container-lowest': '#FFFFFF',
                        'light-surface-container-low': '#F1F5EE',
                        'light-surface-container': '#EBEFE9',
                        'light-surface-container-high': '#E5E9E3',
                        'light-on-surface': '#181D19',
                        'light-surface-variant': '#DAE5DA',
                        'light-on-surface-variant': '#3F4941',
                        'light-outline': '#6F7A71',
                        'light-outline-variant': '#BEC9BF',
                    },
                    borderRadius: {
                        'sm': '6px',
                        'DEFAULT': '12px',
                        'md': '14px',
                        'lg': '16px',
                        'xl': '20px',
                        '2xl': '24px',
                        'full': '9999px',
                    },
                    fontFamily: {
                        'display': ['"Instrument Sans"', 'sans-serif'],
                        'headline': ['"Instrument Sans"', 'sans-serif'],
                        'title': ['"Instrument Sans"', 'sans-serif'],
                        'body': ['"Plus Jakarta Sans"', '"Alata"', 'sans-serif'],
                        'label': ['"Instrument Sans"', 'sans-serif'],
                        'mono': ['"Source Code Pro"', 'monospace'],
                    },
                    boxShadow: {
                        'soft': '0 2px 10px rgba(0, 0, 0, 0.03), 0 1px 3px rgba(0, 0, 0, 0.02)',
                        'card': '0 4px 20px -2px rgba(0, 40, 20, 0.05), 0 2px 6px -1px rgba(0, 0, 0, 0.02)',
                    }
                }
            }
        };
    </script>
    <style>
        .material-symbols-outlined {
            display: inline-block;
            width: 1em;
            height: 1em;
            line-height: 1 !important;
            box-sizing: content-box;
            overflow: hidden;
            white-space: nowrap;
            direction: ltr;
            vertical-align: middle;
        }
        body {
            background-color: #EEF4ED;
            color: #181D19;
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        @keyframes toastIn {
            from { opacity: 0; transform: translateY(-16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-toast {
            animation: toastIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
    </style>
</head>
<body class="antialiased min-h-screen">

    <!-- Toast Notification Overlay -->
    <div id="toastNotification" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 hidden transition-all">
        <div class="flex items-center gap-2.5 px-4 py-3 bg-light-primary text-white rounded-2xl shadow-xl border border-emerald-400/30 text-xs font-semibold animate-toast">
            <span class="material-symbols-outlined text-emerald-300 text-lg">check_circle</span>
            <span id="toastMessage">Item berhasil ditambahkan ke keranjang!</span>
        </div>
    </div>

    <!-- Outer Frame for Desktop with Mobile Center Container -->
    <div class="min-h-screen max-w-md mx-auto bg-light-surface flex flex-col pb-24 shadow-2xl relative border-x border-light-outline-variant/30">

        <!-- Top Header Navigation -->
        <header class="sticky top-0 z-30 bg-light-surface/95 backdrop-blur-md border-b border-light-outline-variant/50 px-4 py-3.5 flex items-center justify-between gap-3 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-light-primary text-light-on-primary flex items-center justify-center shrink-0 shadow-sm shadow-light-primary/30">
                    <span class="material-symbols-outlined" style="font-size: 22px;" aria-hidden="true">directions_run</span>
                </div>
                <div class="flex flex-col">
                    <span class="font-title font-bold text-base text-light-on-surface leading-tight">SportShop</span>
                    <span class="text-[11px] font-medium text-light-on-surface-variant">Sepatu Olahraga Pelajar</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <!-- Admin Portal Shortcut -->
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full bg-light-surface-container-low border border-light-outline-variant text-[11px] font-bold text-light-primary hover:bg-light-primary hover:text-white transition-colors" title="Masuk ke Panel Admin">
                    <i class="fa-solid fa-lock text-[10px]"></i>
                    <span class="hidden sm:inline">Admin</span>
                </a>

                <!-- Cart Button with Animated Badge -->
                <button type="button" onclick="openCartModal()" aria-label="Buka keranjang belanja" class="relative inline-flex items-center justify-center w-10 h-10 rounded-full bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container-low transition-colors">
                    <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true">shopping_bag</span>
                    <span id="cartCountBadge" class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-5 h-5 px-1 rounded-full bg-accent text-white font-bold text-[11px] tabular-nums shadow-sm">
                        2
                    </span>
                </button>
            </div>
        </header>

        <!-- Main Content Body -->
        <main class="flex-1 flex flex-col gap-6 px-4 pt-4">

            <!-- Searchbar & Filter Section -->
            <section aria-label="Pencarian produk">
                <form method="GET" action="{{ route('store.index') }}" class="space-y-2">
                    <div class="flex items-center gap-2 bg-light-surface-container-lowest border border-light-outline-variant rounded-xl px-3.5 py-2.5 focus-within:border-light-primary focus-within:ring-2 focus-within:ring-light-primary/20 transition-all shadow-sm">
                        <span class="material-symbols-outlined text-light-outline shrink-0" style="font-size: 20px;" aria-hidden="true">search</span>
                        <input id="searchInput" name="q" type="search" value="{{ request('q') }}" aria-label="Cari sepatu olahraga" placeholder="Cari sepatu lari, futsal, basket..."
                               class="w-full bg-transparent border-0 p-0 text-xs font-medium text-light-on-surface placeholder:text-light-outline focus:ring-0">
                        <button type="submit" aria-label="Cari produk" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-light-surface-container-low text-light-primary hover:bg-light-surface-variant transition-colors shrink-0">
                            <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">tune</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <select name="brand" onchange="this.form.submit()" class="w-full rounded-lg border-light-outline-variant bg-white text-[10px] font-semibold text-light-on-surface py-2">
                            <option value="">Semua merek</option>
                            @foreach($brands as $brandName)
                                <option value="{{ $brandName }}" {{ request('brand') === $brandName ? 'selected' : '' }}>{{ $brandName }}</option>
                            @endforeach
                        </select>
                        <select name="sort" onchange="this.form.submit()" class="w-full rounded-lg border-light-outline-variant bg-white text-[10px] font-semibold text-light-on-surface py-2">
                            <option value="">Terbaru</option>
                            <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Harga terendah</option>
                            <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Harga tertinggi</option>
                            <option value="newest" {{ request('sort') === 'newest' ? 'selected' : '' }}>Produk baru</option>
                        </select>
                        <a href="{{ route('store.index') }}" class="inline-flex items-center justify-center rounded-lg border border-light-outline-variant bg-light-surface-container-low text-[10px] font-bold text-light-primary">Reset</a>
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    </div>
                </form>
            </section>

            <!-- Student Promo Hero Banner -->
            <section aria-label="Promo pelajar">
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-tr from-light-primary via-light-primary-container to-emerald-700 text-light-on-primary grid grid-cols-12 items-center shadow-card">
                    <div class="col-span-7 p-4 sm:p-5 flex flex-col items-start gap-2 z-10">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-accent text-white text-[10px] font-extrabold tracking-wider uppercase shadow-sm">
                            PROMO PELAJAR
                        </span>
                        <h1 class="font-headline text-xl sm:text-2xl font-black text-white leading-tight">
                            Diskon s/d 35%
                        </h1>
                        <p class="text-[11px] text-light-on-primary-container leading-relaxed">
                            Sepatu lari & futsal pilihan untuk latihan sekolah dan kompetisi.
                        </p>
                        <a href="#katalog" class="mt-1 inline-flex items-center gap-1.5 bg-white text-light-primary px-3.5 py-1.5 rounded-full text-xs font-bold hover:bg-emerald-50 transition-all shadow-sm active:scale-95">
                            <span>Lihat Promo</span>
                            <span class="material-symbols-outlined" style="font-size: 16px;" aria-hidden="true">arrow_forward</span>
                        </a>
                    </div>
                    <div class="col-span-5 h-full min-h-36 relative overflow-hidden flex items-center justify-center">
                        <img src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80"
                             alt="Sepatu promo pelajar"
                             class="w-full h-full object-cover transform -rotate-12 hover:rotate-0 transition-transform duration-300">
                    </div>
                </div>
            </section>

            <!-- Category Filter Chips -->
            <section aria-label="Kategori sepatu" class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-title font-bold text-sm text-light-on-surface">Kategori Sepatu</h2>
                    <button type="button" onclick="selectCategory('Semua')" class="text-xs font-bold text-light-primary hover:underline">Lihat semua</button>
                </div>

                <div class="flex items-center gap-2 overflow-x-auto pb-1 -mx-4 px-4 scrollbar-none" id="categoryChips">
                    <a href="{{ route('store.index') }}" class="category-chip inline-flex items-center gap-1.5 px-4 py-2 rounded-full {{ !request('category') ? 'bg-light-primary text-light-on-primary shadow-sm' : 'bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface' }} shrink-0 text-xs font-bold transition-all">
                        Semua
                    </a>
                    @foreach($categories as $category)
                        @if(str_starts_with($category->slug, 'sepatu-'))
                            <a href="{{ route('store.index', array_filter(['category' => $category->slug, 'brand' => request('brand'), 'sort' => request('sort'), 'q' => request('q')])) }}"
                               class="category-chip inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full {{ request('category') === $category->slug ? 'bg-light-primary text-light-on-primary shadow-sm' : 'bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface hover:border-light-primary' }} shrink-0 text-xs font-semibold transition-all">
                                <span>{{ $category->name }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>

            <!-- Product Catalog Grid -->
            <section id="katalog" aria-label="Katalog sepatu olahraga" class="flex flex-col gap-3">
                <div class="flex items-baseline justify-between">
                    <h2 class="font-title font-bold text-sm text-light-on-surface">Pilihan Pelajar</h2>
                    <span id="productCounterText" class="text-xs text-light-on-surface-variant font-mono">{{ $products->total() }} produk</span>
                </div>

                <div class="grid grid-cols-2 gap-3.5 items-stretch" id="productsGrid">

                    @if(false)
                    <!-- Product Card 1 -->
                    <article data-category="Lari" data-name="Nike Air Zoom Pegasus 40" class="product-item bg-light-surface-container-lowest border border-light-outline-variant rounded-2xl overflow-hidden flex flex-col h-full hover:border-light-primary transition-all duration-200 shadow-sm hover:shadow-card">
                        <div class="relative bg-light-surface-container-low aspect-[4/3] w-full overflow-hidden group">
                            <img src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80" alt="Nike Air Zoom Pegasus 40" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-2 left-2 inline-flex items-center px-2 py-0.5 rounded-full bg-accent text-white text-[10px] font-bold tabular-nums shadow-sm">
                                -17%
                            </span>
                            <button type="button" onclick="toggleWishlist(this, 'Nike Air Zoom Pegasus 40')" aria-label="Simpan ke wishlist" class="wishlist-btn absolute top-2 right-2 w-7 h-7 rounded-full bg-white/90 text-light-on-surface-variant flex items-center justify-center hover:text-rose-500 transition-colors shadow-sm">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">favorite</span>
                            </button>
                        </div>
                        <div class="p-3 flex flex-col gap-1 flex-1">
                            <span class="text-[10px] font-extrabold uppercase text-light-primary tracking-wider">NIKE</span>
                            <h3 class="font-title font-bold text-xs text-light-on-surface leading-snug line-clamp-2">Air Zoom Pegasus 40</h3>
                            <div class="mt-auto pt-2 flex flex-col">
                                <span class="text-[10px] text-light-on-surface-variant line-through tabular-nums">Rp 1.499.000</span>
                                <span class="font-title font-black text-xs sm:text-sm text-light-on-surface tabular-nums">Rp 1.249.000</span>
                            </div>
                            <button type="button" onclick="addToCart('Nike Air Zoom Pegasus 40', 1249000)" class="mt-2 w-full py-1.5 px-2 rounded-xl bg-light-primary hover:bg-light-primary-container text-white text-[11px] font-bold transition-all flex items-center justify-center gap-1 active:scale-95 shadow-sm">
                                <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                <span>Beli</span>
                            </button>
                        </div>
                    </article>

                    <!-- Product Card 2 -->
                    <article data-category="Futsal" data-name="Ortuseight Catalyst Legion V4 IN" class="product-item bg-light-surface-container-lowest border border-light-outline-variant rounded-2xl overflow-hidden flex flex-col h-full hover:border-light-primary transition-all duration-200 shadow-sm hover:shadow-card">
                        <div class="relative bg-light-surface-container-low aspect-[4/3] w-full overflow-hidden group">
                            <img src="https://images.unsplash.com/photo-1511556532299-8f662fc26c06?auto=format&fit=crop&w=600&q=80" alt="Ortuseight Catalyst Legion V4" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-2 left-2 inline-flex items-center px-2 py-0.5 rounded-full bg-accent text-white text-[10px] font-bold tabular-nums shadow-sm">
                                -20%
                            </span>
                            <button type="button" onclick="toggleWishlist(this, 'Ortuseight Catalyst Legion V4 IN')" aria-label="Simpan ke wishlist" class="wishlist-btn absolute top-2 right-2 w-7 h-7 rounded-full bg-white/90 text-light-on-surface-variant flex items-center justify-center hover:text-rose-500 transition-colors shadow-sm">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">favorite</span>
                            </button>
                        </div>
                        <div class="p-3 flex flex-col gap-1 flex-1">
                            <span class="text-[10px] font-extrabold uppercase text-light-primary tracking-wider">ORTUSEIGHT</span>
                            <h3 class="font-title font-bold text-xs text-light-on-surface leading-snug line-clamp-2">Catalyst Legion V4 IN</h3>
                            <div class="mt-auto pt-2 flex flex-col">
                                <span class="text-[10px] text-light-on-surface-variant line-through tabular-nums">Rp 549.000</span>
                                <span class="font-title font-black text-xs sm:text-sm text-light-on-surface tabular-nums">Rp 439.000</span>
                            </div>
                            <button type="button" onclick="addToCart('Ortuseight Catalyst Legion V4 IN', 439000)" class="mt-2 w-full py-1.5 px-2 rounded-xl bg-light-primary hover:bg-light-primary-container text-white text-[11px] font-bold transition-all flex items-center justify-center gap-1 active:scale-95 shadow-sm">
                                <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                <span>Beli</span>
                            </button>
                        </div>
                    </article>

                    <!-- Product Card 3 -->
                    <article data-category="Lari" data-name="Adidas Ultraboost Light Core" class="product-item bg-light-surface-container-lowest border border-light-outline-variant rounded-2xl overflow-hidden flex flex-col h-full hover:border-light-primary transition-all duration-200 shadow-sm hover:shadow-card">
                        <div class="relative bg-light-surface-container-low aspect-[4/3] w-full overflow-hidden group">
                            <img src="https://images.unsplash.com/photo-1587563871167-1ee9c731aefb?auto=format&fit=crop&w=600&q=80" alt="Adidas Ultraboost Light" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <button type="button" onclick="toggleWishlist(this, 'Adidas Ultraboost Light Core')" aria-label="Simpan ke wishlist" class="wishlist-btn absolute top-2 right-2 w-7 h-7 rounded-full bg-white/90 text-light-on-surface-variant flex items-center justify-center hover:text-rose-500 transition-colors shadow-sm">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">favorite</span>
                            </button>
                        </div>
                        <div class="p-3 flex flex-col gap-1 flex-1">
                            <span class="text-[10px] font-extrabold uppercase text-light-primary tracking-wider">ADIDAS</span>
                            <h3 class="font-title font-bold text-xs text-light-on-surface leading-snug line-clamp-2">Ultraboost Light Core</h3>
                            <div class="mt-auto pt-2 flex flex-col">
                                <span class="font-title font-black text-xs sm:text-sm text-light-on-surface tabular-nums">Rp 1.650.000</span>
                            </div>
                            <button type="button" onclick="addToCart('Adidas Ultraboost Light Core', 1650000)" class="mt-2 w-full py-1.5 px-2 rounded-xl bg-light-primary hover:bg-light-primary-container text-white text-[11px] font-bold transition-all flex items-center justify-center gap-1 active:scale-95 shadow-sm">
                                <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                <span>Beli</span>
                            </button>
                        </div>
                    </article>

                    <!-- Product Card 4 -->
                    <article data-category="Basket" data-name="Specs Velocity Court Mid" class="product-item bg-light-surface-container-lowest border border-light-outline-variant rounded-2xl overflow-hidden flex flex-col h-full hover:border-light-primary transition-all duration-200 shadow-sm hover:shadow-card">
                        <div class="relative bg-light-surface-container-low aspect-[4/3] w-full overflow-hidden group">
                            <img src="https://images.unsplash.com/photo-1552346154-21d32810aba3?auto=format&fit=crop&w=600&q=80" alt="Specs Lightspeed Basket Mid" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-2 left-2 inline-flex items-center px-2 py-0.5 rounded-full bg-accent text-white text-[10px] font-bold tabular-nums shadow-sm">
                                -15%
                            </span>
                            <button type="button" onclick="toggleWishlist(this, 'Specs Velocity Court Mid')" aria-label="Simpan ke wishlist" class="wishlist-btn absolute top-2 right-2 w-7 h-7 rounded-full bg-white/90 text-light-on-surface-variant flex items-center justify-center hover:text-rose-500 transition-colors shadow-sm">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">favorite</span>
                            </button>
                        </div>
                        <div class="p-3 flex flex-col gap-1 flex-1">
                            <span class="text-[10px] font-extrabold uppercase text-light-primary tracking-wider">SPECS</span>
                            <h3 class="font-title font-bold text-xs text-light-on-surface leading-snug line-clamp-2">Velocity Court Mid</h3>
                            <div class="mt-auto pt-2 flex flex-col">
                                <span class="text-[10px] text-light-on-surface-variant line-through tabular-nums">Rp 699.000</span>
                                <span class="font-title font-black text-xs sm:text-sm text-light-on-surface tabular-nums">Rp 594.000</span>
                            </div>
                            <button type="button" onclick="addToCart('Specs Velocity Court Mid', 594000)" class="mt-2 w-full py-1.5 px-2 rounded-xl bg-light-primary hover:bg-light-primary-container text-white text-[11px] font-bold transition-all flex items-center justify-center gap-1 active:scale-95 shadow-sm">
                                <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                <span>Beli</span>
                            </button>
                        </div>
                    </article>

                    @endif
                    @if(isset($products) && count($products) > 0)
                        @foreach($products as $p)
                            <article data-category="{{ $p->categoryRelation?->name ?? 'Lainnya' }}" data-name="{{ $p->name }}" class="product-item bg-light-surface-container-lowest border border-light-outline-variant rounded-2xl overflow-hidden flex flex-col h-full hover:border-light-primary transition-all duration-200 shadow-sm hover:shadow-card">
                                <div class="relative bg-light-surface-container-low aspect-[4/3] w-full overflow-hidden group">
                                    <a href="{{ route('store.products.show', $p->id) }}" class="block h-full">
                                        <img src="{{ $p->image_url ?: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80' }}" alt="{{ $p->name }}" class="w-full h-full object-contain bg-white p-1 group-hover:scale-105 transition-transform duration-300" onerror="this.src='https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80'">
                                    </a>
                                    @if($p->sale_price)
                                        <span class="absolute top-2 left-2 inline-flex items-center px-2 py-0.5 rounded-full bg-accent text-white text-[10px] font-bold tabular-nums shadow-sm">
                                            -{{ $p->discount_percent }}%
                                        </span>
                                    @endif
                                    <button type="button" onclick="toggleWishlist(this, '{{ addslashes($p->name) }}')" aria-label="Simpan ke wishlist" class="wishlist-btn absolute top-2 right-2 w-7 h-7 rounded-full bg-white/90 text-light-on-surface-variant flex items-center justify-center hover:text-rose-500 transition-colors shadow-sm">
                                        <span class="material-symbols-outlined text-base" aria-hidden="true">favorite</span>
                                    </button>
                                </div>
                                <div class="p-3 flex flex-col gap-1 flex-1">
                                    <span class="text-[10px] font-extrabold uppercase text-light-primary tracking-wider">{{ $p->brand }} • {{ $p->categoryRelation?->name }}</span>
                                    <a href="{{ route('store.products.show', $p->id) }}"><h3 class="font-title font-bold text-xs text-light-on-surface leading-snug line-clamp-2">{{ $p->name }}</h3></a>
                                    <span class="text-[9px] font-bold {{ $p->stock > 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $p->stock > 0 ? 'Stok tersedia · ' . $p->stock . ' unit' : 'Stok habis' }}</span>
                                    <div class="mt-auto pt-2 flex flex-col">
                                        @if($p->sale_price)
                                            <span class="text-[10px] text-light-on-surface-variant line-through tabular-nums">Rp {{ number_format($p->price, 0, ',', '.') }}</span>
                                            <span class="font-title font-black text-xs sm:text-sm text-light-on-surface tabular-nums">Rp {{ number_format($p->sale_price, 0, ',', '.') }}</span>
                                        @else
                                            <span class="font-title font-black text-xs sm:text-sm text-light-on-surface tabular-nums">Rp {{ number_format($p->price, 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                    <button type="button" onclick="addToCart('{{ addslashes($p->name) }}', {{ $p->sale_price ?: $p->price }})" class="mt-2 w-full py-1.5 px-2 rounded-xl bg-light-primary hover:bg-light-primary-container text-white text-[11px] font-bold transition-all flex items-center justify-center gap-1 active:scale-95 shadow-sm">
                                        <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                        <span>Beli</span>
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    @endif

                </div>

                @if($products->hasPages())
                    <div class="pt-2">{{ $products->links() }}</div>
                @endif

                <!-- Empty State Search Result -->
                <div id="noProductFound" class="hidden py-12 text-center text-light-outline">
                    <span class="material-symbols-outlined text-4xl mb-2 text-slate-300 block">search_off</span>
                    <p class="font-bold text-sm text-slate-700">Tidak ada sepatu yang cocok</p>
                    <p class="text-xs text-slate-400 mt-1">Coba gunakan kata kunci lain seperti lari, futsal, atau specs.</p>
                </div>
            </section>
        </main>

        <!-- Bottom Mobile App Navigation -->
        <nav aria-label="Navigasi utama" class="fixed bottom-0 left-0 right-0 z-40 max-w-md mx-auto bg-white/95 backdrop-blur border-t border-light-outline-variant px-2 py-1.5 shadow-lg">
            <ul class="grid grid-cols-5 items-center">
                <li>
                    <a href="{{ url('/store') }}" aria-current="page" class="flex flex-col items-center gap-1 py-1 text-light-primary font-bold">
                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full bg-light-surface-variant">
                            <span class="material-symbols-outlined" style="font-size: 20px; font-variation-settings: 'FILL' 1;" aria-hidden="true">home</span>
                        </span>
                        <span class="text-[10px]">Beranda</span>
                    </a>
                </li>
                <li>
                    <a href="#katalog" class="flex flex-col items-center gap-1 py-1 text-light-on-surface-variant hover:text-light-primary transition-colors">
                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full">
                            <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true">grid_view</span>
                        </span>
                        <span class="text-[10px]">Katalog</span>
                    </a>
                </li>
                <li>
                    <button type="button" onclick="openCartModal()" class="w-full flex flex-col items-center gap-1 py-1 text-light-on-surface-variant hover:text-light-primary transition-colors">
                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full relative">
                            <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true">shopping_bag</span>
                            <span id="navCartDot" class="absolute top-1 right-2 w-2 h-2 rounded-full bg-accent"></span>
                        </span>
                        <span class="text-[10px]">Keranjang</span>
                    </button>
                </li>
                <li>
                    <button type="button" onclick="showToast('Fitur Wishlist aktif tersinkron ke akun!')" class="w-full flex flex-col items-center gap-1 py-1 text-light-on-surface-variant hover:text-light-primary transition-colors">
                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full">
                            <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true">favorite</span>
                        </span>
                        <span class="text-[10px]">Wishlist</span>
                    </button>
                </li>
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center gap-1 py-1 text-light-on-surface-variant hover:text-light-primary transition-colors">
                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full">
                            <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true">person</span>
                        </span>
                        <span class="text-[10px]">Admin</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Cart Preview Modal / Drawer -->
        <div id="cartModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4 transition-opacity">
            <div class="bg-white rounded-t-3xl sm:rounded-3xl max-w-md w-full p-6 shadow-2xl max-h-[85vh] flex flex-col border border-slate-200 animate-modal-pop">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-light-primary text-white flex items-center justify-center font-bold">
                            <span class="material-symbols-outlined text-base">shopping_bag</span>
                        </div>
                        <h3 class="font-title font-bold text-base text-slate-900">Keranjang Belanja</h3>
                    </div>
                    <button type="button" onclick="closeCartModal()" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                        <span class="material-symbols-outlined text-xl">close</span>
                    </button>
                </div>

                <div class="py-4 space-y-3 overflow-y-auto flex-1 text-xs" id="cartItemsList">
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center gap-3">
                            <img src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80" alt="Nike Pegasus" class="w-12 h-12 rounded-lg object-cover bg-white">
                            <div>
                                <span class="font-bold text-slate-900 block">Nike Air Zoom Pegasus 40</span>
                                <span class="text-[10px] text-slate-400">Ukuran: 42 • 1 pcs</span>
                            </div>
                        </div>
                        <span class="font-black text-slate-900">Rp 1.249.000</span>
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center gap-3">
                            <img src="https://images.unsplash.com/photo-1511556532299-8f662fc26c06?auto=format&fit=crop&w=600&q=80" alt="Ortuseight" class="w-12 h-12 rounded-lg object-cover bg-white">
                            <div>
                                <span class="font-bold text-slate-900 block">Ortuseight Catalyst Legion V4</span>
                                <span class="text-[10px] text-slate-400">Ukuran: 41 • 1 pcs</span>
                            </div>
                        </div>
                        <span class="font-black text-slate-900">Rp 439.000</span>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-semibold text-slate-500">Estimasi Total:</span>
                        <span id="cartTotalSum" class="font-title font-black text-base text-light-primary">Rp 1.688.000</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="closeCartModal()" class="py-2.5 px-4 rounded-xl border border-slate-300 hover:bg-slate-100 text-slate-700 font-bold text-xs transition-colors">
                            Lanjut Belanja
                        </button>
                        <a href="{{ route('admin.dashboard') }}" class="py-2.5 px-4 rounded-xl bg-light-primary hover:bg-light-primary-container text-white font-bold text-xs text-center transition-all shadow-md active:scale-95">
                            Checkout Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Frontend Interactive Script -->
    <script>
        let cartCount = 2;
        let cartTotal = 1688000;

        function showToast(message) {
            const toast = document.getElementById('toastNotification');
            const msg = document.getElementById('toastMessage');
            msg.innerText = message;
            toast.classList.remove('hidden');
            clearTimeout(window.toastTimer);
            window.toastTimer = setTimeout(() => {
                toast.classList.add('hidden');
            }, 2500);
        }

        function addToCart(name, price) {
            cartCount++;
            cartTotal += price;
            document.getElementById('cartCountBadge').innerText = cartCount;

            const list = document.getElementById('cartItemsList');
            const newItem = document.createElement('div');
            newItem.className = 'flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200 animate-fade-in';
            newItem.innerHTML = `
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-lg bg-emerald-100 text-light-primary flex items-center justify-center font-bold">
                        <span class="material-symbols-outlined text-xl">shopping_cart</span>
                    </div>
                    <div>
                        <span class="font-bold text-slate-900 block">${name}</span>
                        <span class="text-[10px] text-slate-400">Ukuran: Standar • 1 pcs</span>
                    </div>
                </div>
                <span class="font-black text-slate-900">Rp ${price.toLocaleString('id-ID')}</span>
            `;
            list.prepend(newItem);
            document.getElementById('cartTotalSum').innerText = `Rp ${cartTotal.toLocaleString('id-ID')}`;

            showToast(`"${name}" berhasil ditambahkan ke keranjang!`);
        }

        function toggleWishlist(btn, name) {
            const icon = btn.querySelector('.material-symbols-outlined');
            if (btn.classList.contains('text-rose-500')) {
                btn.classList.remove('text-rose-500');
                btn.classList.add('text-light-on-surface-variant');
                icon.style.fontVariationSettings = "'FILL' 0";
                showToast(`"${name}" dihapus dari wishlist.`);
            } else {
                btn.classList.add('text-rose-500');
                btn.classList.remove('text-light-on-surface-variant');
                icon.style.fontVariationSettings = "'FILL' 1";
                showToast(`"${name}" disimpan ke wishlist!`);
            }
        }

        function filterProductsBySearch(query) {
            const q = query.toLowerCase().trim();
            const items = document.querySelectorAll('.product-item');
            let visibleCount = 0;

            items.forEach(item => {
                const name = (item.getAttribute('data-name') || '').toLowerCase();
                const cat = (item.getAttribute('data-category') || '').toLowerCase();
                if (name.includes(q) || cat.includes(q)) {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            const emptyEl = document.getElementById('noProductFound');
            const counterEl = document.getElementById('productCounterText');
            if (visibleCount === 0) {
                emptyEl.classList.remove('hidden');
            } else {
                emptyEl.classList.add('hidden');
            }
            counterEl.innerText = `${visibleCount} produk`;
        }

        function resetSearch() {
            document.getElementById('searchInput').value = '';
            filterProductsBySearch('');
        }

        function selectCategory(category, button) {
            // Update chip styles
            document.querySelectorAll('.category-chip').forEach(c => {
                c.classList.remove('bg-light-primary', 'text-light-on-primary', 'shadow-sm');
                c.classList.add('bg-light-surface-container-lowest', 'text-light-on-surface');
            });
            if (button) {
                button.classList.add('bg-light-primary', 'text-light-on-primary', 'shadow-sm');
                button.classList.remove('bg-light-surface-container-lowest', 'text-light-on-surface');
            }

            const items = document.querySelectorAll('.product-item');
            let visibleCount = 0;

            items.forEach(item => {
                const itemCat = item.getAttribute('data-category') || '';
                if (category === 'Semua' || itemCat.toLowerCase().includes(category.toLowerCase())) {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            const emptyEl = document.getElementById('noProductFound');
            const counterEl = document.getElementById('productCounterText');
            if (visibleCount === 0) {
                emptyEl.classList.remove('hidden');
            } else {
                emptyEl.classList.add('hidden');
            }
            counterEl.innerText = `${visibleCount} produk`;
        }

        function openCartModal() {
            document.getElementById('cartModal').classList.remove('hidden');
        }

        function closeCartModal() {
            document.getElementById('cartModal').classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeCartModal();
        });
    </script>
</body>
</html>
