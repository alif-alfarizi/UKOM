<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TurnstileService
{
    private const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function isConfigured(): bool
    {
        return is_string(config('services.turnstile.site_key'))
            && trim(config('services.turnstile.site_key')) !== ''
            && is_string(config('services.turnstile.secret_key'))
            && trim(config('services.turnstile.secret_key')) !== ''
            && $this->hostname() !== null;
    }

    public function siteKey(): ?string
    {
        $siteKey = config('services.turnstile.site_key');

        return is_string($siteKey) && trim($siteKey) !== '' ? trim($siteKey) : null;
    }

    public function hostname(): ?string
    {
        $hostname = config('services.turnstile.hostname');

        if (is_string($hostname) && trim($hostname) !== '') {
            $hostname = trim($hostname);
            return preg_match('/\A[A-Za-z0-9.-]+\z/', $hostname) === 1 ? $hostname : null;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($appHost) && preg_match('/\A[A-Za-z0-9.-]+\z/', $appHost) === 1
            ? $appHost
            : null;
    }

    public function verifyToken(string $token, string $action, ?string $remoteIp = null): ?bool
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $payload = [
            'secret' => config('services.turnstile.secret_key'),
            'response' => $token,
        ];

        if ($remoteIp) {
            $payload['remoteip'] = $remoteIp;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::SITEVERIFY_URL, $payload);
        } catch (ConnectionException) {
            return null;
        }

        if (!$response->successful() || !is_array($result = $response->json())) {
            return null;
        }

        $errorCodes = $result['error-codes'] ?? [];
        if (is_array($errorCodes)
            && array_intersect($errorCodes, ['invalid-input-secret', 'missing-input-secret', 'internal-error', 'bad-request'])) {
            return null;
        }

        if (($result['success'] ?? false) !== true) {
            return false;
        }

        $expectedHostname = $this->hostname();
        if ($expectedHostname !== null
            && (!is_string($result['hostname'] ?? null)
                || !hash_equals(strtolower($expectedHostname), strtolower($result['hostname'])))) {
            return false;
        }

        return is_string($result['action'] ?? null)
            && hash_equals($action, $result['action']);
    }
}
