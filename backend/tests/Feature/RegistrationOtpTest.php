<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\User;
use App\Services\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(TurnstileService::class, function ($mock) {
            $mock->shouldReceive('isConfigured')->andReturn(true);
            $mock->shouldReceive('verifyToken')->andReturn(true);
        });
    }

    public function test_user_is_created_and_logged_in_only_after_valid_email_otp(): void
    {
        Mail::fake();
        $email = 'budi.santoso@sportshop.test';

        $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => $email,
            'password' => 'Customer123!',
            'password_confirmation' => 'Customer123!',
            'phone' => '081234567890',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertAccepted()
            ->assertJsonStructure(['message', 'email', 'expires_in', 'resend_after']);

        $this->assertDatabaseMissing('users', ['email' => $email]);

        $code = $this->latestOtpFor($email);

        $this->postJson('/api/register/verify', [
            'email' => $email,
            'code' => $code,
        ])->assertOk()
            ->assertJsonStructure(['message', 'user', 'token']);

        $this->assertNotNull(User::where('email', $email)->value('email_verified_at'));

        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'Customer123!',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertOk()
            ->assertJsonStructure(['message', 'user', 'token']);
    }

    public function test_invalid_and_expired_otp_do_not_create_a_user(): void
    {
        Mail::fake();
        $email = 'expired@sportshop.test';

        $this->postJson('/api/register', [
            'name' => 'Expired User',
            'email' => $email,
            'password' => 'Customer123!',
            'password_confirmation' => 'Customer123!',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertAccepted();

        $validCode = $this->latestOtpFor($email);
        $invalidCode = $validCode === '000000' ? '000001' : '000000';
        $this->postJson('/api/register/verify', [
            'email' => $email,
            'code' => $invalidCode,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Kode OTP tidak sesuai. Periksa kembali email Anda.');

        $this->travel(11)->minutes();

        $this->postJson('/api/register/verify', [
            'email' => $email,
            'code' => '123456',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Kode OTP sudah kedaluwarsa. Minta kode baru untuk melanjutkan.');

        $this->postJson('/api/register/resend-otp', ['email' => $email])
            ->assertAccepted();

        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_otp_attempts_are_limited_and_resend_replaces_the_code(): void
    {
        Mail::fake();
        $email = 'retry@sportshop.test';

        $this->postJson('/api/register', [
            'name' => 'Retry User',
            'email' => $email,
            'password' => 'Customer123!',
            'password_confirmation' => 'Customer123!',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertAccepted();

        $invalidCode = $this->latestOtpFor($email) === '123456' ? '123455' : '123456';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/register/verify', [
                'email' => $email,
                'code' => $invalidCode,
            ])->assertUnprocessable();
        }

        $this->postJson('/api/register/verify', [
            'email' => $email,
            'code' => $invalidCode,
        ])->assertStatus(429);

        $this->travel(61)->seconds();
        $this->postJson('/api/register/resend-otp', ['email' => $email])
            ->assertAccepted();

        $code = $this->latestOtpFor($email);

        $this->postJson('/api/register/verify', [
            'email' => $email,
            'code' => $code,
        ])->assertOk();
    }

    public function test_registration_otp_email_template_displays_the_code_and_expiry(): void
    {
        $this->view('emails.registration-otp', ['code' => '123456'])
            ->assertSee('123456')
            ->assertSee('10 menit');
    }

    private function latestOtpFor(string $email): string
    {
        $codes = [];

        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$codes, $email) {
            if ($mail->hasTo($email)) {
                $codes[] = $mail->code;

                return true;
            }

            return false;
        });

        return end($codes);
    }
}
