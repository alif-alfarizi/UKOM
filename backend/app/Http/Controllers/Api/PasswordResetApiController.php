<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use App\Services\TurnstileRequestVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class PasswordResetApiController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const GENERIC_MESSAGE = 'Jika email terdaftar, kode reset password akan dikirim.';

    public function __construct(private TurnstileRequestVerifier $turnstileVerifier) {}

    public function sendCode(Request $request): JsonResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
        ]);

        if ($captchaError = $this->turnstileVerifier->verify($request, 'password_reset')) {
            return $captchaError;
        }

        $email = $validated['email'];
        $cacheKey = $this->cacheKey($email);
        $pending = Cache::get($cacheKey);
        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->where('is_active', true)
            ->first();

        if ($user && (!is_array($pending) || ($pending['resend_available_at'] ?? 0) <= now()->timestamp)) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = now()->addMinutes(10);

            Cache::put($cacheKey, [
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => $expiresAt->timestamp,
                'resend_available_at' => now()->addSeconds(60)->timestamp,
            ], $expiresAt);

            try {
                Mail::to($user->email)->send(new PasswordResetOtpMail($code));
            } catch (Throwable $exception) {
                Cache::forget($cacheKey);
                throw $exception;
            }
        }

        return response()->json(['message' => self::GENERIC_MESSAGE], 202);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
            'code' => 'required|string|digits:6',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $email = $validated['email'];
        $cacheKey = $this->cacheKey($email);
        $pending = Cache::get($cacheKey);
        if (!is_array($pending)
            || ($pending['expires_at'] ?? 0) <= now()->timestamp
            || ($pending['attempts'] ?? self::MAX_ATTEMPTS) >= self::MAX_ATTEMPTS) {
            return $this->invalidCodeResponse();
        }

        if (!Hash::check($validated['code'], $pending['code_hash'] ?? '')) {
            $pending['attempts']++;
            Cache::put(
                $cacheKey,
                $pending,
                now()->setTimestamp($pending['expires_at'])
            );

            return $this->invalidCodeResponse();
        }

        $updated = DB::transaction(function () use ($email, $validated) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$user) {
                return false;
            }

            $user->password = $validated['password'];
            $user->save();
            $user->tokens()->delete();

            return true;
        });

        Cache::forget($cacheKey);
        if (!$updated) {
            return $this->invalidCodeResponse();
        }

        return response()->json([
            'message' => 'Password berhasil diubah. Silakan masuk dengan password baru.',
        ]);
    }

    private function cacheKey(string $email): string
    {
        return 'password-reset-otp:'.hash('sha256', $email);
    }

    private function invalidCodeResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Kode reset tidak valid atau sudah kedaluwarsa. Minta kode baru untuk melanjutkan.',
        ], 422);
    }
}
