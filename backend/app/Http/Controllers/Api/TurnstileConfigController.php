<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TurnstileService;

class TurnstileConfigController extends Controller
{
    public function show(TurnstileService $turnstile)
    {
        $hostname = $turnstile->hostname();
        if (!$turnstile->isConfigured() || !$turnstile->siteKey() || !$hostname) {
            return response()->json([
                'message' => 'Verifikasi keamanan belum dikonfigurasi.',
            ], 503);
        }

        return response()->json([
            'site_key' => $turnstile->siteKey(),
            'hostname' => $hostname,
        ]);
    }
}
