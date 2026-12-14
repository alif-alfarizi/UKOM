<?php

namespace Tests\Feature;

use App\Services\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.site_key' => 'public-site-key',
            'services.turnstile.secret_key' => 'server-secret-key',
            'services.turnstile.hostname' => 'shop.example.test',
        ]);
    }

    public function test_valid_turnstile_token_must_match_action_and_hostname(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => 'shop.example.test',
                'action' => 'login',
            ]),
        ]);

        $this->assertTrue(app(TurnstileService::class)->verifyToken('valid-token', 'login'));
    }

    public function test_turnstile_rejects_failed_and_wrong_context_tokens(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
                ->push(['success' => false, 'error-codes' => ['timeout-or-duplicate']])
                ->push(['success' => true, 'hostname' => 'shop.example.test', 'action' => 'register'])
                ->push(['success' => true, 'hostname' => 'attacker.example.test', 'action' => 'login']),
        ]);

        $service = app(TurnstileService::class);
        $this->assertFalse($service->verifyToken('expired-token', 'login'));
        $this->assertFalse($service->verifyToken('wrong-action-token', 'login'));
        $this->assertFalse($service->verifyToken('wrong-host-token', 'login'));
    }

    public function test_turnstile_service_failure_is_reported_as_unavailable(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([], 503),
        ]);

        $this->assertNull(app(TurnstileService::class)->verifyToken('valid-token', 'login'));
    }

    public function test_captcha_config_endpoint_only_returns_the_public_site_key(): void
    {
        $this->getJson('/api/captcha/config')
            ->assertOk()
            ->assertExactJson([
                'site_key' => 'public-site-key',
                'hostname' => 'shop.example.test',
            ])
            ->assertJsonMissingPath('secret_key');
    }

    public function test_captcha_config_endpoint_fails_when_keys_are_missing(): void
    {
        config([
            'services.turnstile.site_key' => '',
            'services.turnstile.secret_key' => '',
        ]);

        $this->getJson('/api/captcha/config')
            ->assertStatus(503)
            ->assertJsonPath('message', 'Verifikasi keamanan belum dikonfigurasi.');
    }

    public function test_hostname_defaults_to_the_application_url_host(): void
    {
        config([
            'services.turnstile.hostname' => '',
            'app.url' => 'http://sportshop.local:8000',
        ]);

        $this->getJson('/api/captcha/config')
            ->assertOk()
            ->assertJsonPath('hostname', 'sportshop.local');

        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => 'sportshop.local',
                'action' => 'login',
            ]),
        ]);

        $this->assertTrue(app(TurnstileService::class)->verifyToken('valid-token', 'login'));
    }
}
