<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'sportshop-web-client.apps.googleusercontent.com']);
        $this->mock(TurnstileService::class, function ($mock) {
            $mock->shouldReceive('isConfigured')->andReturn(true);
            $mock->shouldReceive('verifyToken')->andReturn(true);
        });
    }

    public function test_verified_google_identity_creates_a_customer_and_returns_a_sanctum_token(): void
    {
        $this->fakeGoogleToken();

        $response = $this->postJson('/api/login/google', [
            'id_token' => 'valid-google-id-token',
            'turnstile_token' => 'valid-turnstile-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'new.customer@example.com')
            ->assertJsonPath('user.name', 'New Customer')
            ->assertJsonPath('user.role', 'USER')
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'avatar']]);

        $this->assertDatabaseHas('users', [
            'email' => 'new.customer@example.com',
            'google_id' => 'google-sub-123',
            'role' => 'USER',
        ]);
        $this->assertNotNull(User::where('email', 'new.customer@example.com')->first()->email_verified_at);
    }

    public function test_verified_google_identity_links_an_existing_account_without_creating_a_duplicate(): void
    {
        $user = User::create([
            'name' => 'Existing Admin',
            'email' => 'new.customer@example.com',
            'role' => 'ADMIN',
            'password' => 'existing-password',
        ]);
        $this->fakeGoogleToken();

        $response = $this->postJson('/api/login/google', [
            'id_token' => 'valid-google-id-token',
            'turnstile_token' => 'valid-turnstile-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', 'ADMIN');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => 'google-sub-123',
        ]);
    }

    public function test_invalid_google_identity_is_rejected_without_creating_a_user(): void
    {
        $this->fakeGoogleToken(['aud' => 'another-client.apps.googleusercontent.com']);

        $this->postJson('/api/login/google', [
            'id_token' => 'invalid-google-id-token',
            'turnstile_token' => 'valid-turnstile-token',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Token Google tidak valid atau sudah kedaluwarsa.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_unverified_or_expired_google_identity_is_rejected(): void
    {
        $this->fakeGoogleToken(['email_verified' => 'false']);
        $this->postJson('/api/login/google', [
            'id_token' => 'unverified-token',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertUnauthorized();

        $this->fakeGoogleToken(['exp' => (string) (now()->timestamp - 1)]);
        $this->postJson('/api/login/google', [
            'id_token' => 'expired-token',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_account_linked_to_a_different_identity_is_rejected(): void
    {
        User::create([
            'name' => 'Existing Customer',
            'email' => 'new.customer@example.com',
            'role' => 'USER',
            'google_id' => 'different-google-sub',
            'password' => 'existing-password',
        ]);
        $this->fakeGoogleToken();

        $this->postJson('/api/login/google', [
            'id_token' => 'valid-google-id-token',
            'turnstile_token' => 'valid-turnstile-token',
        ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Email ini sudah terhubung ke akun Google lain.');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_inactive_existing_account_cannot_sign_in_with_google(): void
    {
        User::create([
            'name' => 'Inactive Customer',
            'email' => 'new.customer@example.com',
            'role' => 'USER',
            'is_active' => false,
            'password' => 'existing-password',
        ]);
        $this->fakeGoogleToken();

        $this->postJson('/api/login/google', [
            'id_token' => 'valid-google-id-token',
            'turnstile_token' => 'valid-turnstile-token',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun ini tidak aktif. Hubungi administrator.');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_inactive_existing_account_cannot_sign_in_with_password(): void
    {
        User::factory()->create([
            'email' => 'inactive.customer@example.com',
            'is_active' => false,
            'password' => Hash::make('CorrectPassword123'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'inactive.customer@example.com',
            'password' => 'CorrectPassword123',
            'turnstile_token' => 'valid-turnstile-token',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun ini tidak aktif. Hubungi administrator.');
    }

    public function test_password_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'missing@example.com',
                'password' => 'wrong-password',
                'turnstile_token' => 'valid-turnstile-token',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/login', [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertTooManyRequests();
    }

    public function test_missing_google_client_configuration_returns_a_clear_error(): void
    {
        config(['services.google.client_id' => null]);
        Http::fake();

        $this->postJson('/api/login/google', [
            'id_token' => 'valid-google-id-token',
            'turnstile_token' => 'valid-turnstile-token',
        ])
            ->assertStatus(503)
            ->assertJsonPath('message', 'Google Sign-In belum dikonfigurasi di server.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('users', 0);
    }

    private function fakeGoogleToken(array $overrides = []): void
    {
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response(array_merge([
                'aud' => 'sportshop-web-client.apps.googleusercontent.com',
                'iss' => 'https://accounts.google.com',
                'sub' => 'google-sub-123',
                'email' => 'new.customer@example.com',
                'email_verified' => 'true',
                'name' => 'New Customer',
                'picture' => 'https://lh3.googleusercontent.com/avatar.jpg',
                'iat' => (string) now()->timestamp,
                'exp' => (string) now()->addHour()->timestamp,
            ], $overrides)),
        ]);
    }
}
