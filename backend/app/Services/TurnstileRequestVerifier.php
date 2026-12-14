<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TurnstileRequestVerifier
{
    public function __construct(private TurnstileService $turnstile) {}

    public function verify(Request $request, string $action): ?JsonResponse
    {
        if (!$this->turnstile->isConfigured()) {
            return response()->json([
                'message' => 'Verifikasi keamanan belum dikonfigurasi. Silakan hubungi administrator.',
            ], 503);
        }

        $token = $request->input('turnstile_token');
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            return response()->json([
                'message' => 'Selesaikan verifikasi keamanan terlebih dahulu.',
            ], 422);
        }

        $verified = $this->turnstile->verifyToken($token, $action, $request->ip());
        if ($verified === null) {
            return response()->json([
                'message' => 'Layanan verifikasi keamanan sedang tidak tersedia. Coba lagi nanti.',
            ], 503);
        }

        if (!$verified) {
            return response()->json([
                'message' => 'Verifikasi keamanan tidak valid atau kedaluwarsa. Silakan coba lagi.',
            ], 422);
        }

        return null;
    }
}
