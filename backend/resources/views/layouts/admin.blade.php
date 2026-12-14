<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') — SportShop Management</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Instrument+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Tailwind CSS with Design Tokens -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        display: ['"Instrument Sans"', '"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#F4FAF6',
                            100: '#E6F4EC',
                            200: '#C3E5D3',
                            300: '#95CFB1',
                            400: '#5FB48B',
                            500: '#0D6E42',
                            600: '#005430',
                            700: '#004325',
                            800: '#00331C',
                            900: '#002514',
                        },
                        sport: {
                            50: '#F4FAF6',
                            100: '#E6F4EC',
                            200: '#C3E5D3',
                            500: '#0D6E42',
                            600: '#005430',
                            700: '#004325',
                            900: '#002514',
                        },
                        accent: {
                            DEFAULT: '#F26419',
                            hover: '#D9530E',
                            light: '#FFF1E8',
                            dark: '#A43D00',
                        },
                        surface: {
                            light: '#F6FBF4',
                            card: '#FFFFFF',
                            muted: '#F1F5EE',
                            border: '#E2E8E2',
                        },
                        dark: {
                            surface: '#0F1511',
                            card: '#161E19',
                            border: '#232E27',
                            muted: '#8B9A90',
                        }
                    },
                    borderRadius: {
                        'sm': '6px',
                        'DEFAULT': '12px',
                        'md': '14px',
                        'lg': '16px',
                        'xl': '20px',
                        '2xl': '24px',
                    },
                    boxShadow: {
                        'soft': '0 2px 10px rgba(0, 0, 0, 0.03), 0 1px 3px rgba(0, 0, 0, 0.02)',
                        'card': '0 4px 20px -2px rgba(0, 40, 20, 0.05), 0 2px 6px -1px rgba(0, 0, 0, 0.02)',
                        'card-hover': '0 10px 25px -4px rgba(0, 50, 25, 0.08), 0 4px 10px -2px rgba(0, 0, 0, 0.04)',
                        'modal': '0 25px 50px -12px rgba(0, 0, 0, 0.25)',
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            --color-primary: #005430;
            --color-primary-light: #0D6E42;
            --color-accent: #F26419;
            --color-bg: #F6FBF4;
            --color-surface: #FFFFFF;
            --color-border: #E2E8E2;
            --color-text: #181D19;
            --color-text-muted: #5D685E;
        }

        body {
            background-color: var(--color-bg);
            color: var(--color-text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Custom Scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.02);
        }
        ::-webkit-scrollbar-thumb {
            background: #CBD5CD;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #9DB0A1;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: #2D3E33;
        }

        /* Focus Ring Standard */
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
            outline: 2px solid #0D6E42;
            outline-offset: 2px;
        }

        /* Smooth Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes modalPop {
            from { opacity: 0; transform: scale(0.96) translateY(8px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .animate-modal-pop {
            animation: modalPop 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Form Inputs Uniformity */
        .admin-input {
            width: 100%;
            border-radius: 0.75rem;
            border: 1px solid #D4DED5;
            background-color: #FFFFFF;
            padding: 0.625rem 0.875rem;
            font-size: 0.8125rem;
            line-height: 1.25rem;
            color: #181D19;
            transition: all 0.15s ease-in-out;
        }
        .admin-input:focus {
            outline: none;
            border-color: #0D6E42;
            box-shadow: 0 0 0 3px rgba(13, 110, 66, 0.15);
        }
        .admin-input::placeholder {
            color: #8C998F;
        }
        .admin-input:disabled {
            background-color: #F1F5EE;
            color: #79867C;
            cursor: not-allowed;
            border-color: #E2E8E2;
        }

        /* Responsive Table Horizontal Scroll Shadow */
        .table-container {
            position: relative;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
    @yield('styles')
</head>
<body class="min-h-screen flex flex-col md:flex-row antialiased bg-[#F6FBF4] text-[#181D19]">

    <!-- Mobile Top Header Bar -->
    <header class="md:hidden bg-[#0F1511] text-white px-4 py-3 flex items-center justify-between border-b border-dark-border sticky top-0 z-50 shadow-md">
        <div class="flex items-center space-x-2.5">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-brand-600 to-brand-400 flex items-center justify-center text-white shadow-md shadow-brand-500/20">
                <i class="fa-solid fa-bolt text-sm"></i>
            </div>
            <div>
                <span class="font-display font-extrabold text-base tracking-wide text-white">SPORT<span class="text-accent">SHOP</span></span>
                <span class="block text-[9px] uppercase tracking-widest text-emerald-400 font-semibold -mt-0.5">Admin Management</span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.profile.index') }}" class="w-8 h-8 rounded-full bg-emerald-950/80 border border-emerald-800 text-emerald-200 flex items-center justify-center text-xs font-bold">
                {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
            </a>
            <button id="mobileMenuBtn" type="button" aria-label="Buka menu navigasi" aria-expanded="false" class="p-2 rounded-xl text-slate-300 hover:text-white hover:bg-white/10 transition-colors">
                <i class="fa-solid fa-bars text-lg"></i>
            </button>
        </div>
    </header>

    <!-- Mobile Menu Backdrop -->
    <div id="mobileBackdrop" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden md:hidden transition-opacity"></div>

    <!-- Sidebar Navigation -->
    <aside id="sidebar" class="hidden md:flex flex-col w-64 bg-[#0F1511] text-slate-300 fixed md:sticky top-0 h-screen z-40 transition-transform duration-200 flex-shrink-0 border-r border-[#1F2B22]">
        
        <!-- Sidebar Brand Logo -->
        <div class="h-16 flex items-center justify-between px-5 border-b border-[#1E2921] bg-[#0B0F0C]">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-brand-600 via-brand-500 to-emerald-400 flex items-center justify-center text-white shadow-lg shadow-brand-600/30 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-bolt text-base"></i>
                </div>
                <div>
                    <span class="font-display font-extrabold text-lg text-white tracking-wider flex items-center gap-1">
                        SPORT<span class="text-accent">SHOP</span>
                    </span>
                    <span class="block text-[10px] text-emerald-400 font-semibold tracking-widest uppercase -mt-0.5">Workspace</span>
                </div>
            </a>
            <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-950/80 text-emerald-300 border border-emerald-800/80 font-mono font-semibold">v2.4</span>
        </div>

        <!-- Sidebar Navigation Menu Links -->
        <div class="flex-1 py-4 px-3 overflow-y-auto sidebar-scroll space-y-1 text-sm font-medium">
            
            <!-- Section: Menu Utama -->
            <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-[#6E8174] mb-2 pt-1">Utama</p>

            <a href="{{ route('admin.dashboard') }}" class="flex items-center px-3 py-2.5 rounded-xl transition-all group {{ request()->routeIs('admin.dashboard') ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/25 ring-1 ring-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                <i class="fa-solid fa-gauge-high w-5 text-center mr-3 text-sm {{ request()->routeIs('admin.dashboard') ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300' }}"></i>
                <span>Dashboard</span>
            </a>

            <!-- Section: Katalog Produk -->
            <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-[#6E8174] mt-5 mb-2">Katalog & Produk</p>

            <a href="{{ route('admin.products.index') }}" class="flex items-center px-3 py-2.5 rounded-xl transition-all group {{ request()->routeIs('admin.products.*') ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/25 ring-1 ring-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                <i class="fa-solid fa-shoe-prints w-5 text-center mr-3 text-sm {{ request()->routeIs('admin.products.*') ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300' }}"></i>
                <span class="flex-1">Katalog Produk</span>
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-white/10 text-slate-300">
                    {{ \App\Models\Product::count() }}
                </span>
            </a>

            <a href="{{ route('admin.categories.index') }}" class="flex items-center px-3 py-2.5 rounded-xl transition-all group {{ request()->routeIs('admin.categories.*') ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/25 ring-1 ring-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                <i class="fa-solid fa-tags w-5 text-center mr-3 text-sm {{ request()->routeIs('admin.categories.*') ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300' }}"></i>
                <span>Kategori Produk</span>
            </a>

            <!-- Section: Operasional & Transaksi -->
            <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-[#6E8174] mt-5 mb-2">Operasional</p>

            @php
                $pendingOrdersCount = \App\Models\Order::where('status', 'pending')->count();
                $pendingPaymentCount = \App\Models\Order::where('payment_status', 'MENUNGGU PEMBAYARAN')->count();
            @endphp

            <a href="{{ route('admin.orders.index') }}" class="flex items-center px-3 py-2.5 rounded-xl transition-all group {{ request()->routeIs('admin.orders.*') ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/25 ring-1 ring-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                <i class="fa-solid fa-box-archive w-5 text-center mr-3 text-sm {{ request()->routeIs('admin.orders.*') ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300' }}"></i>
                <span class="flex-1">Semua Pesanan</span>
                @if($pendingOrdersCount > 0)
                    <span class="ml-auto bg-amber-500/20 text-amber-300 text-[11px] px-2 py-0.5 rounded-full font-bold border border-amber-500/30">
                        {{ $pendingOrdersCount }}
                    </span>
                @endif
            </a>

            <a href="{{ route('admin.payments.index') }}" class="flex items-center px-3 py-2.5 rounded-xl transition-all group {{ request()->routeIs('admin.payments.*') ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/25 ring-1 ring-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                <i class="fa-solid fa-credit-card w-5 text-center mr-3 text-sm {{ request()->routeIs('admin.payments.*') ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300' }}"></i>
                <span class="flex-1">Verifikasi Bayar</span>
                @if($pendingPaymentCount > 0)
                    <span class="ml-auto bg-rose-500/25 text-rose-300 text-[11px] px-2 py-0.5 rounded-full font-bold border border-rose-500/40 animate-pulse">
                        {{ $pendingPaymentCount }}
                    </span>
                @endif
            </a>

            <a href="{{ route('admin.shipping.index') }}" class="flex items-center px-3 py-2.5 rounded-xl transition-all group {{ request()->routeIs('admin.shipping.*') ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/25 ring-1 ring-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                <i class="fa-solid fa-truck-fast w-5 text-center mr-3 text-sm {{ request()->routeIs('admin.shipping.*') ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300' }}"></i>
                <span>Pengiriman & Resi</span>
            </a>

            <a href="{{ route('admin.customers.index') }}" class="flex items-center px-3 py-2.5 rounded-xl transition-all group {{ request()->routeIs('admin.customers.*') ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/25 ring-1 ring-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                <i class="fa-solid fa-users w-5 text-center mr-3 text-sm {{ request()->routeIs('admin.customers.*') ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300' }}"></i>
                <span>Data Pelanggan</span>
            </a>

            <!-- Section: Pengaturan Akun -->
            <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-[#6E8174] mt-5 mb-2">Pengaturan</p>

            <a href="{{ route('admin.profile.index') }}" class="flex items-center px-3 py-2.5 rounded-xl transition-all group {{ request()->routeIs('admin.profile.*') ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/25 ring-1 ring-emerald-400/30' : 'text-slate-300 hover:bg-white/[0.06] hover:text-white' }}">
                <i class="fa-solid fa-user-shield w-5 text-center mr-3 text-sm {{ request()->routeIs('admin.profile.*') ? 'text-emerald-300' : 'text-slate-400 group-hover:text-emerald-300' }}"></i>
                <span>Akun & Keamanan</span>
            </a>
        </div>

        <!-- Sidebar Footer Admin Profile Card -->
        <div class="p-3 border-t border-[#1E2921] bg-[#0A0E0B]">
            <div class="flex items-center justify-between p-2 rounded-xl bg-white/[0.04] border border-white/[0.08] hover:border-emerald-500/30 transition-colors">
                <a href="{{ route('admin.profile.index') }}" class="flex items-center space-x-2.5 overflow-hidden flex-1 group">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-brand-600 to-emerald-400 text-white font-bold text-sm flex items-center justify-center shadow-sm flex-shrink-0">
                        {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="truncate">
                        <p class="text-xs font-bold text-white group-hover:text-emerald-300 transition-colors truncate">
                            {{ Auth::user()->name ?? 'Administrator' }}
                        </p>
                        <p class="text-[10px] text-slate-400 font-mono truncate">
                            {{ Auth::user()->email ?? 'admin@sportshop.test' }}
                        </p>
                    </div>
                </a>
                <form action="{{ route('admin.logout') }}" method="POST" class="inline flex-shrink-0">
                    @csrf
                    <button type="submit" title="Keluar / Logout" class="text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 p-2 rounded-lg transition-all" aria-label="Keluar">
                        <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        
        <!-- Top Navigation Header -->
        <header class="h-16 bg-white/95 backdrop-blur border-b border-[#E2E8E2] px-4 md:px-8 flex items-center justify-between sticky top-0 z-30 shadow-sm">
            <div class="flex items-center space-x-3">
                <div class="hidden sm:flex items-center text-xs font-medium text-slate-500">
                    <span class="hover:text-brand-600 transition-colors">SportShop</span>
                    <i class="fa-solid fa-chevron-right text-[10px] mx-2 text-slate-300"></i>
                    <span class="text-slate-800 font-semibold">@yield('page-title', 'Dashboard')</span>
                </div>
                <div class="sm:hidden">
                    <h1 class="text-base font-bold text-slate-900 leading-tight">@yield('page-title', 'Dashboard')</h1>
                </div>
            </div>

            <!-- Top Header Right Actions -->
            <div class="flex items-center space-x-3 sm:space-x-4">
                <!-- System Status Pill -->
                <div class="hidden lg:flex items-center space-x-2 bg-emerald-50 text-emerald-800 border border-emerald-200/80 text-xs px-3 py-1.5 rounded-full font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Backend Sync Aktif</span>
                </div>

                <!-- Admin Profile Pill -->
                <a href="{{ route('admin.profile.index') }}" class="flex items-center space-x-2.5 p-1 sm:pr-3 rounded-full hover:bg-slate-100 transition-colors border border-transparent hover:border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-brand-700 text-white flex items-center justify-center text-xs font-bold shadow-sm">
                        {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="hidden md:block text-left">
                        <span class="block text-xs font-bold text-slate-800 leading-none">{{ Auth::user()->name ?? 'Admin' }}</span>
                        <span class="text-[10px] text-emerald-700 font-semibold uppercase">Superadmin</span>
                    </div>
                </a>
            </div>
        </header>

        <!-- Main Body Wrapper -->
        <main class="flex-1 p-4 md:p-8 max-w-7xl w-full mx-auto">
            
            <!-- Global Flash Notification Alerts -->
            @if(session('success'))
                <div class="mb-6 flex items-start p-4 bg-emerald-50/90 border border-emerald-200 rounded-2xl text-emerald-900 text-sm shadow-sm animate-fade-in">
                    <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0 mr-3 mt-0.5">
                        <i class="fa-solid fa-circle-check text-base"></i>
                    </div>
                    <div class="flex-1 pt-1 font-medium">
                        {{ session('success') }}
                    </div>
                    <button type="button" onclick="this.closest('.animate-fade-in').remove()" class="text-emerald-500 hover:text-emerald-800 p-1 rounded-lg transition-colors" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 flex items-start p-4 bg-rose-50/90 border border-rose-200 rounded-2xl text-rose-900 text-sm shadow-sm animate-fade-in">
                    <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0 mr-3 mt-0.5">
                        <i class="fa-solid fa-triangle-exclamation text-base"></i>
                    </div>
                    <div class="flex-1 pt-1 font-medium">
                        {{ session('error') }}
                    </div>
                    <button type="button" onclick="this.closest('.animate-fade-in').remove()" class="text-rose-500 hover:text-rose-800 p-1 rounded-lg transition-colors" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
            @endif

            @if(session('warning'))
                <div class="mb-6 flex items-start p-4 bg-amber-50/90 border border-amber-200 rounded-2xl text-amber-900 text-sm shadow-sm animate-fade-in">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0 mr-3 mt-0.5">
                        <i class="fa-solid fa-circle-exclamation text-base"></i>
                    </div>
                    <div class="flex-1 pt-1 font-medium">
                        {{ session('warning') }}
                    </div>
                    <button type="button" onclick="this.closest('.animate-fade-in').remove()" class="text-amber-500 hover:text-amber-800 p-1 rounded-lg transition-colors" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
            @endif

            @if(session('info'))
                <div class="mb-6 flex items-start p-4 bg-sky-50/90 border border-sky-200 rounded-2xl text-sky-900 text-sm shadow-sm animate-fade-in">
                    <div class="w-8 h-8 rounded-xl bg-sky-100 text-sky-600 flex items-center justify-center flex-shrink-0 mr-3 mt-0.5">
                        <i class="fa-solid fa-circle-info text-base"></i>
                    </div>
                    <div class="flex-1 pt-1 font-medium">
                        {{ session('info') }}
                    </div>
                    <button type="button" onclick="this.closest('.animate-fade-in').remove()" class="text-sky-500 hover:text-sky-800 p-1 rounded-lg transition-colors" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
            @endif

            <!-- Main Page Content Section -->
            @yield('content')

        </main>

        <!-- Admin Global Footer -->
        <footer class="bg-white border-t border-[#E2E8E2] py-4 px-6 md:px-8 text-center md:flex md:items-center md:justify-between text-xs text-slate-500">
            <p>&copy; 2026 <strong class="text-slate-800 font-bold">SportShop</strong> — Sistem Manajemen E-Commerce Olahraga Terpadu.</p>
            <div class="mt-2 md:mt-0 flex items-center justify-center space-x-4 text-slate-400">
                <span class="inline-flex items-center text-emerald-700 font-semibold"><i class="fa-solid fa-shield-halved mr-1 text-emerald-600"></i> Terenkripsi & Aman</span>
                <span>•</span>
                <span>Midtrans Integrated</span>
            </div>
        </footer>

    </div>

    <!-- Mobile Drawer Script -->
    <script>
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        const mobileBackdrop = document.getElementById('mobileBackdrop');

        function toggleSidebar() {
            if (!sidebar || !mobileMenuBtn) return;
            const isOpen = !sidebar.classList.contains('hidden');
            if (isOpen) {
                sidebar.classList.add('hidden');
                sidebar.classList.remove('flex');
                if (mobileBackdrop) mobileBackdrop.classList.add('hidden');
                mobileMenuBtn.setAttribute('aria-expanded', 'false');
            } else {
                sidebar.classList.remove('hidden');
                sidebar.classList.add('flex');
                if (mobileBackdrop) mobileBackdrop.classList.remove('hidden');
                mobileMenuBtn.setAttribute('aria-expanded', 'true');
            }
        }

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', toggleSidebar);
        }
        if (mobileBackdrop) {
            mobileBackdrop.addEventListener('click', toggleSidebar);
        }

        // Close on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar && !sidebar.classList.contains('hidden') && window.innerWidth < 768) {
                toggleSidebar();
            }
        });
    </script>
    @yield('scripts')
</body>
</html>
