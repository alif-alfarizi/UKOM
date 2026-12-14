<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('web')->check() && strtoupper(Auth::guard('web')->user()->role ?? '') === 'ADMIN') {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ], [
            'login.required' => 'Email atau username admin wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $input = trim($credentials['login']);
        $user = User::where('email', $input)
            ->orWhere('name', $input)
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withInput($request->only('login'))->with('error', 'Kredensial salah. Email/username atau password tidak cocok.');
        }

        if (!$user->is_active) {
            return back()->withInput($request->only('login'))->with('error', 'Akun tidak aktif. Hubungi administrator.');
        }

        if (strtoupper($user->role ?? '') !== 'ADMIN') {
            return back()->withInput($request->only('login'))->with('error', 'Akses ditolak. Akun Anda bukan Administrator.');
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'))->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Anda telah berhasil logout.');
    }
}
