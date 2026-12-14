<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationOtpMail;
use App\Models\User;
use App\Services\TurnstileRequestVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\Client\ConnectionException;

class AuthApiController extends Controller
{
    public function __construct(private TurnstileRequestVerifier $turnstileVerifier) {}

    public function register(Request $request)
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'password_confirmation' => 'required|same:password',
            'phone' => 'nullable|string|max:20',
        ]);

        if ($captchaError = $this->turnstileVerifier->verify($request, 'register')) {
            return $captchaError;
        }

        $cacheKey = $this->registrationOtpCacheKey($validated['email']);
        $pendingRegistration = Cache::get($cacheKey);

        if ($pendingRegistration && $pendingRegistration['resend_available_at'] > now()->timestamp) {
            $retryAfter = $pendingRegistration['resend_available_at'] - now()->timestamp;

            return response()->json([
                'message' => "Tunggu {$retryAfter} detik sebelum meminta kode baru.",
                'retry_after' => $retryAfter,
            ], 429);
        }

        $code = $this->newRegistrationOtp();
        Mail::to($validated['email'])->send(new RegistrationOtpMail($code));

        Cache::put($cacheKey, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'otp_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10)->timestamp,
            'resend_available_at' => now()->addSeconds(60)->timestamp,
            'registration_expires_at' => now()->addMinutes(30)->timestamp,
            'attempts' => 0,
        ], now()->addMinutes(30));

        return $this->registrationOtpSentResponse($validated['email'], 'Kode OTP telah dikirim ke email Anda.');
    }

    public function verifyRegistrationOtp(Request $request)
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
            'code' => 'required|string|digits:6',
        ]);

        $cacheKey = $this->registrationOtpCacheKey($validated['email']);
        $pendingRegistration = Cache::get($cacheKey);

        if (! $pendingRegistration) {
            return response()->json([
                'message' => 'Data pendaftaran tidak ditemukan atau sudah kedaluwarsa. Silakan daftar kembali.',
            ], 422);
        }

        if ($pendingRegistration['attempts'] >= 5) {
            return response()->json([
                'message' => 'Batas percobaan kode OTP tercapai. Minta kode baru untuk melanjutkan.',
            ], 429);
        }

        if ($pendingRegistration['expires_at'] <= now()->timestamp) {
            return response()->json([
                'message' => 'Kode OTP sudah kedaluwarsa. Minta kode baru untuk melanjutkan.',
            ], 422);
        }

        if (! Hash::check($validated['code'], $pendingRegistration['otp_hash'])) {
            $pendingRegistration['attempts']++;
            Cache::put(
                $cacheKey,
                $pendingRegistration,
                now()->setTimestamp($pendingRegistration['registration_expires_at'])
            );

            return response()->json([
                'message' => 'Kode OTP tidak sesuai. Periksa kembali email Anda.',
            ], 422);
        }

        $user = User::create([
            'name' => $pendingRegistration['name'],
            'email' => $pendingRegistration['email'],
            'phone' => $pendingRegistration['phone'],
            'role' => 'USER',
            'password' => $pendingRegistration['password'],
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        Cache::forget($cacheKey);

        $token = $user->createToken('android-sportshop')->plainTextToken;

        return response()->json([
            'message' => 'Email berhasil diverifikasi. Selamat datang, '.$user->name.'!',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function resendRegistrationOtp(Request $request)
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
        ]);

        $cacheKey = $this->registrationOtpCacheKey($validated['email']);
        $pendingRegistration = Cache::get($cacheKey);

        if (! $pendingRegistration) {
            return response()->json([
                'message' => 'Data pendaftaran tidak ditemukan atau sudah kedaluwarsa. Silakan daftar kembali.',
            ], 422);
        }

        if ($pendingRegistration['resend_available_at'] > now()->timestamp) {
            $retryAfter = $pendingRegistration['resend_available_at'] - now()->timestamp;

            return response()->json([
                'message' => "Tunggu {$retryAfter} detik sebelum meminta kode baru.",
                'retry_after' => $retryAfter,
            ], 429);
        }

        $code = $this->newRegistrationOtp();
        Mail::to($pendingRegistration['email'])->send(new RegistrationOtpMail($code));

        $pendingRegistration['otp_hash'] = Hash::make($code);
        $pendingRegistration['expires_at'] = now()->addMinutes(10)->timestamp;
        $pendingRegistration['resend_available_at'] = now()->addSeconds(60)->timestamp;
        $pendingRegistration['registration_expires_at'] = now()->addMinutes(30)->timestamp;
        $pendingRegistration['attempts'] = 0;

        Cache::put($cacheKey, $pendingRegistration, now()->addMinutes(30));

        return $this->registrationOtpSentResponse(
            $pendingRegistration['email'],
            'Kode OTP baru telah dikirim ke email Anda.'
        );
    }

    private function registrationOtpCacheKey(string $email): string
    {
        return 'registration-otp:'.hash('sha256', $email);
    }

    private function newRegistrationOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function registrationOtpSentResponse(string $email, string $message)
    {
        return response()->json([
            'message' => $message,
            'email' => $email,
            'expires_in' => 600,
            'resend_after' => 60,
        ], 202);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($captchaError = $this->turnstileVerifier->verify($request, 'login')) {
            return $captchaError;
        }

        $input = trim($validated['email']);
        // Dukung login dengan email ATAU username (nama)
        $user = User::where('email', $input)
            ->orWhere('name', $input)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Username/email atau password salah. Silakan periksa kembali kredensial Anda.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Akun ini tidak aktif. Hubungi administrator.',
            ], 403);
        }

        $token = $user->createToken('android-sportshop')->plainTextToken;

        return response()->json([
            'message' => 'Selamat datang, '.$user->name.'!',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function googleLogin(Request $request)
    {
        $validated = $request->validate([
            'id_token' => 'required|string|max:8192',
        ]);
        $clientId = config('services.google.client_id');

        if (! is_string($clientId) || trim($clientId) === '') {
            return response()->json([
                'message' => 'Google Sign-In belum dikonfigurasi di server.',
            ], 503);
        }

        if ($captchaError = $this->turnstileVerifier->verify($request, 'login')) {
            return $captchaError;
        }

        try {
            $googleResponse = Http::timeout(5)->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $validated['id_token'],
            ]);
        } catch (ConnectionException) {
            return response()->json([
                'message' => 'Layanan verifikasi Google sedang tidak tersedia. Coba lagi nanti.',
            ], 503);
        }

        if ($googleResponse->serverError() || $googleResponse->status() === 429) {
            return response()->json([
                'message' => 'Layanan verifikasi Google sedang tidak tersedia. Coba lagi nanti.',
            ], 503);
        }

        $claims = $googleResponse->json();
        if (! $googleResponse->successful() || ! is_array($claims) || ! $this->hasValidGoogleClaims($claims, $clientId)) {
            return response()->json([
                'message' => 'Token Google tidak valid atau sudah kedaluwarsa.',
            ], 401);
        }

        $email = Str::lower(trim($claims['email']));
        $googleId = $claims['sub'];
        $googleName = trim((string) ($claims['name'] ?? ''));
        $googleName = $googleName !== '' ? Str::limit($googleName, 255, '') : Str::before($email, '@');
        $picture = $this->verifiedGooglePicture($claims['picture'] ?? null);

        $result = DB::transaction(function () use ($email, $googleId, $googleName, $picture) {
            $user = User::where('google_id', $googleId)->lockForUpdate()->first();

            if ($user && Str::lower($user->email) !== $email) {
                return ['error' => 'Akun Google ini sudah terhubung ke alamat email lain.', 'status' => 409];
            }

            if (! $user) {
                $user = User::whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            }

            if ($user && $user->google_id && ! hash_equals((string) $user->google_id, $googleId)) {
                return ['error' => 'Email ini sudah terhubung ke akun Google lain.', 'status' => 409];
            }

            if ($user && ! $user->is_active) {
                return ['error' => 'Akun ini tidak aktif. Hubungi administrator.', 'status' => 403];
            }

            if (! $user) {
                $user = User::create([
                    'name' => $googleName,
                    'email' => $email,
                    'role' => 'USER',
                    'password' => Str::random(64),
                    'avatar' => $picture,
                    'google_id' => $googleId,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            } else {
                $user->google_id = $googleId;
                if (! $user->email_verified_at) {
                    $user->email_verified_at = now();
                }
                if (! $user->avatar && $picture) {
                    $user->avatar = $picture;
                }
                $user->save();
            }

            return ['user' => $user];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
            ], $result['status']);
        }

        $user = $result['user'];
        $token = $user->createToken('android-sportshop')->plainTextToken;

        return response()->json([
            'message' => 'Selamat datang, '.$user->name.'!',
            'user' => $user,
            'token' => $token,
        ]);
    }

    private function hasValidGoogleClaims(array $claims, string $clientId): bool
    {
        $expiresAt = filter_var($claims['exp'] ?? null, FILTER_VALIDATE_INT);
        $issuedAt = filter_var($claims['iat'] ?? null, FILTER_VALIDATE_INT);
        $email = $claims['email'] ?? null;
        $emailVerified = $claims['email_verified'] ?? null;

        return is_string($claims['aud'] ?? null)
            && hash_equals($clientId, $claims['aud'])
            && in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            && is_string($claims['sub'] ?? null)
            && $claims['sub'] !== ''
            && is_string($email)
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && in_array($emailVerified, [true, 'true', 1, '1'], true)
            && $expiresAt !== false
            && $expiresAt > now()->timestamp
            && $issuedAt !== false
            && $issuedAt <= now()->timestamp + 60;
    }

    private function verifiedGooglePicture(mixed $picture): ?string
    {
        if (! is_string($picture) || filter_var($picture, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return parse_url($picture, PHP_URL_SCHEME) === 'https' ? $picture : null;
    }

    public function logout(Request $request)
    {
        if ($request->user()) {
            $request->user()->currentAccessToken()->delete();
        }

        return response()->json([
            'message' => 'Berhasil logout.',
        ]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function getProfile(Request $request)
    {
        return response()->json($request->user());
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|string',
            'avatar_file' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        if (isset($validated['name']) && ! empty($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (array_key_exists('phone', $validated)) {
            $user->phone = $validated['phone'];
        }
        if (array_key_exists('avatar', $validated)) {
            $user->avatar = $validated['avatar'];
        }

        $previousAvatarPath = $user->avatar_url;
        if ($request->hasFile('avatar_file')) {
            $avatarPath = $request->file('avatar_file')->store('profile/avatars', 'public');
            if ($avatarPath === false) {
                return response()->json([
                    'message' => 'Foto profil gagal disimpan.',
                ], 500);
            }
            $user->avatar_url = $avatarPath;
        }

        $user->save();

        if (
            $request->hasFile('avatar_file')
            && is_string($previousAvatarPath)
            && str_starts_with($previousAvatarPath, 'profile/avatars/')
        ) {
            Storage::disk('public')->delete($previousAvatarPath);
        }

        return response()->json($user);
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Password saat ini tidak sesuai.',
            ], 422);
        }

        $user->password = Hash::make($validated['new_password']);
        $user->save();

        return response()->json([
            'message' => 'Password berhasil diperbarui.',
        ]);
    }
}
