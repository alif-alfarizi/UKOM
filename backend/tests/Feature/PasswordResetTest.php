<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use App\Services\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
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

    public function test_user_can_reset_password_with_one_time_email_code(): void
    {
        Mail::fake();
        $email = 'customer@sportshop.test';
        $user = User::factory()->create([
            'email' => $email,
            'password' => 'OriginalPassword123',
        ]);
        $user->createToken('existing-device');

        $this->postJson('/api/password/forgot', [
            'email' => $email,
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertAccepted()
            ->assertJsonPath('message', 'Jika email terdaftar, kode reset password akan dikirim.')
            ->assertJsonMissingPath('code');

        $code = $this->sentCodeFor($email);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id]);

        $this->postJson('/api/password/reset', [
            'email' => $email,
            'code' => $code === '000000' ? '000001' : '000000',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertUnprocessable();

        $this->postJson('/api/password/reset', [
            'email' => $email,
            'code' => $code,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertOk()
            ->assertJsonPath('message', 'Password berhasil diubah. Silakan masuk dengan password baru.');

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_unknown_email_gets_the_same_response_without_sending_mail(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'registered@sportshop.test']);

        $knownResponse = $this->postJson('/api/password/forgot', [
            'email' => 'registered@sportshop.test',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertAccepted();

        $unknownResponse = $this->postJson('/api/password/forgot', [
            'email' => 'unknown@sportshop.test',
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertAccepted();

        $this->assertSame($knownResponse->json('message'), $unknownResponse->json('message'));
        Mail::assertSent(PasswordResetOtpMail::class, fn (PasswordResetOtpMail $mail) => $mail->hasTo('registered@sportshop.test'));
        Mail::assertNotSent(
            PasswordResetOtpMail::class,
            fn (PasswordResetOtpMail $mail) => $mail->hasTo('unknown@sportshop.test')
        );
    }

    public function test_reset_code_stops_after_five_incorrect_attempts(): void
    {
        Mail::fake();
        $email = 'limited@sportshop.test';
        $user = User::factory()->create(['email' => $email]);

        $this->postJson('/api/password/forgot', [
            'email' => $email,
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertAccepted();

        $code = $this->sentCodeFor($email);
        $wrongCode = $code === '000000' ? '000001' : '000000';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/password/reset', [
                'email' => $email,
                'code' => $wrongCode,
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/password/reset', [
            'email' => $email,
            'code' => $code,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertUnprocessable();
        $this->assertFalse(Hash::check('NewPassword123', $user->fresh()->password));
    }

    public function test_reset_code_expires_after_ten_minutes(): void
    {
        Mail::fake();
        $email = 'expired@sportshop.test';
        User::factory()->create(['email' => $email]);

        $this->postJson('/api/password/forgot', [
            'email' => $email,
            'turnstile_token' => 'valid-turnstile-token',
        ])->assertAccepted();

        $code = $this->sentCodeFor($email);
        $this->travel(11)->minutes();

        $this->postJson('/api/password/reset', [
            'email' => $email,
            'code' => $code,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertUnprocessable();
    }

    public function test_password_reset_request_requires_turnstile(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'customer@sportshop.test']);

        $this->postJson('/api/password/forgot', [
            'email' => 'customer@sportshop.test',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Selesaikan verifikasi keamanan terlebih dahulu.');

        Mail::assertNothingSent();
    }

    public function test_password_reset_email_template_displays_the_code_and_expiry(): void
    {
        $this->view('emails.password-reset-otp', ['code' => '123456'])
            ->assertSee('123456')
            ->assertSee('10 menit');
    }

    private function sentCodeFor(string $email): string
    {
        $code = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$code, $email) {
            if ($mail->hasTo($email)) {
                $code = $mail->code;

                return true;
            }

            return false;
        });

        $this->assertIsString($code);

        return $code;
    }
}
