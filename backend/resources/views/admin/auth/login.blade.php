<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator — SportShop</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Instrument+Sans:wght@600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        display: ['"Instrument Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#F4FAF6',
                            500: '#0D6E42',
                            600: '#005430',
                            700: '#004325',
                            800: '#00331C',
                            900: '#002514',
                        },
                        accent: {
                            DEFAULT: '#F26419',
                            hover: '#D9530E',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .hero-pattern {
            background-color: #0F1511;
            background-image: radial-gradient(rgba(13, 110, 66, 0.25) 1px, transparent 1px);
            background-size: 28px 28px;
        }
    </style>
</head>
<body class="min-h-screen hero-pattern flex items-center justify-center p-4 antialiased">

    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl p-8 sm:p-10 border border-[#E2E8E2] relative overflow-hidden">
        
        <!-- Top Decorative Gradient Accent Bar -->
        <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-brand-600 via-brand-500 to-accent"></div>

        <!-- Brand Emblem & Title -->
        <div class="text-center mb-8">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-gradient-to-tr from-brand-700 via-brand-600 to-emerald-400 items-center justify-center shadow-xl shadow-brand-600/30 mb-4 transform hover:rotate-6 transition-transform">
                <i class="fa-solid fa-bolt text-3xl text-white"></i>
            </div>
            <h1 class="text-2xl font-black font-display text-slate-900 tracking-tight">SPORT<span class="text-accent">SHOP</span></h1>
            <p class="text-xs font-semibold text-slate-500 mt-1 uppercase tracking-widest">Portal Masuk Administrator</p>
        </div>

        <!-- Flash Messages -->
        @if(session('error'))
            <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs font-semibold flex items-center shadow-sm">
                <i class="fa-solid fa-circle-exclamation text-rose-500 text-base mr-2.5 flex-shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if(session('success'))
            <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs font-semibold flex items-center shadow-sm">
                <i class="fa-solid fa-circle-check text-emerald-500 text-base mr-2.5 flex-shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Form Login -->
        <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4" id="loginForm">
            @csrf
            
            <!-- Email / Username Input -->
            <div>
                <label for="login" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Email atau Username <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-envelope text-sm"></i>
                    </span>
                    <input type="text" id="login" name="login" value="{{ old('login') }}" required
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 text-sm font-medium transition-all"
                        placeholder="Email atau username admin" autocomplete="username">
                </div>
                @error('login')
                    <p class="text-rose-500 text-xs mt-1.5 font-medium flex items-center">
                        <i class="fa-solid fa-circle-exclamation mr-1 text-[10px]"></i> {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Password Input -->
            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Kata Sandi (Password) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-lock text-sm"></i>
                    </span>
                    <input type="password" id="password" name="password" required
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:border-brand-500 text-sm font-medium transition-all"
                        placeholder="••••••••" autocomplete="current-password">
                    <button type="button" onclick="togglePassword()" aria-label="Tampilkan atau sembunyikan kata sandi"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                        <i id="toggleIcon" class="fa-solid fa-eye text-sm"></i>
                    </button>
                </div>
                @error('password')
                    <p class="text-rose-500 text-xs mt-1.5 font-medium flex items-center">
                        <i class="fa-solid fa-circle-exclamation mr-1 text-[10px]"></i> {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Remember me -->
            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center text-xs text-slate-600 font-medium cursor-pointer select-none">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded text-brand-600 border-slate-300 focus:ring-brand-500">
                    <span class="ml-2">Ingat Sesi Saya</span>
                </label>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="submitBtn"
                class="w-full py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 active:scale-[0.99] text-white font-bold text-sm shadow-lg shadow-brand-600/30 transition-all flex items-center justify-center space-x-2">
                <span>Masuk ke Dashboard</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </button>
        </form>

    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
