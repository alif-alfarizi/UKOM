@extends('layouts.admin')

@section('title', 'Pengaturan Akun Admin')
@section('page-title', 'Profil & Keamanan Akun')
@section('page-subtitle', 'Kelola informasi identitas administrator dan perbarui kata sandi akun')

@section('content')
<div class="max-w-4xl mx-auto space-y-8 mb-8">
    
    <!-- Form Biodata Administrator -->
    <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 sm:p-7 shadow-card">
        <div class="flex items-center space-x-2.5 pb-4 mb-5 border-b border-slate-100">
            <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                <i class="fa-solid fa-user-gear text-sm"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900 text-sm">Informasi Akun Administrator</h3>
                <p class="text-[11px] text-slate-400">Data identitas profil pengelola sistem</p>
            </div>
        </div>

        <form action="{{ route('admin.profile.update') }}" method="POST" class="space-y-4 text-xs font-medium">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nama Lengkap Admin <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $admin->name) }}" required
                           class="admin-input font-bold">
                    @error('name') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Alamat Email (Login Utama)
                    </label>
                    <input type="email" value="{{ $admin->email }}" disabled
                           class="admin-input font-mono">
                    <span class="text-[10px] text-slate-400 mt-1 block">Email akun dilindungi dan tidak dapat diubah bebas.</span>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nomor Telepon / WhatsApp
                    </label>
                    <input type="text" name="phone" value="{{ old('phone', $admin->phone) }}" placeholder="08xxxxxxxxxx"
                           class="admin-input font-mono">
                    @error('phone') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Tingkat Hak Akses
                    </label>
                    <div class="flex items-center space-x-2 py-2 px-3 rounded-xl bg-slate-100 border border-slate-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="font-bold text-slate-800">SUPER ADMINISTRATOR</span>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-slate-100">
                <button type="submit" class="py-2.5 px-6 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-xl shadow-md shadow-brand-600/25 transition-all flex items-center space-x-2 active:scale-[0.98]">
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    <span>Simpan Data Profil</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Form Ganti Password -->
    <div class="bg-white rounded-2xl border border-[#E2E8E2] p-6 sm:p-7 shadow-card">
        <div class="flex items-center space-x-2.5 pb-4 mb-5 border-b border-slate-100 text-slate-900">
            <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
                <i class="fa-solid fa-key text-sm"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-900 text-sm">Perbarui Kata Sandi / Password</h3>
                <p class="text-[11px] text-slate-400">Jaga keamanan akun administrator dengan kata sandi yang kuat</p>
            </div>
        </div>

        <form action="{{ route('admin.profile.password') }}" method="POST" class="space-y-4 text-xs font-medium max-w-xl">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="password" id="curPassword" name="current_password" required placeholder="••••••••"
                           class="admin-input pr-10">
                    <button type="button" onclick="togglePass('curPassword', 'curEye')" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                        <i id="curEye" class="fa-solid fa-eye text-xs"></i>
                    </button>
                </div>
                @error('current_password') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Kata Sandi Baru (Minimal 6 Karakter) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="password" id="newPassword" name="new_password" required placeholder="••••••••"
                           class="admin-input pr-10">
                    <button type="button" onclick="togglePass('newPassword', 'newEye')" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                        <i id="newEye" class="fa-solid fa-eye text-xs"></i>
                    </button>
                </div>
                @error('new_password') <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Ulangi Kata Sandi Baru <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="password" id="confPassword" name="new_password_confirmation" required placeholder="••••••••"
                           class="admin-input pr-10">
                    <button type="button" onclick="togglePass('confPassword', 'confEye')" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                        <i id="confEye" class="fa-solid fa-eye text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-slate-100">
                <button type="submit" class="py-2.5 px-6 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl shadow-md transition-all flex items-center space-x-2 active:scale-[0.98]">
                    <i class="fa-solid fa-shield-halved text-xs"></i>
                    <span>Ubah Kata Sandi Akun</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function togglePass(inputId, iconId) {
        const inp = document.getElementById(inputId);
        const ico = document.getElementById(iconId);
        if (inp.type === 'password') {
            inp.type = 'text';
            ico.classList.remove('fa-eye');
            ico.classList.add('fa-eye-slash');
        } else {
            inp.type = 'password';
            ico.classList.remove('fa-eye-slash');
            ico.classList.add('fa-eye');
        }
    }
</script>
@endsection
