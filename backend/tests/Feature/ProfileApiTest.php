<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_profile_name_and_phone(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'phone' => '0811111111',
        ]);
        $token = $user->createToken('profile-test')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/profile', [
                'name' => 'Nama Baru',
                'phone' => '0822222222',
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Nama Baru')
            ->assertJsonPath('phone', '0822222222');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'phone' => '0822222222',
        ]);
    }

    public function test_authenticated_user_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');
        $previousAvatarPath = 'profile/avatars/old-avatar.jpg';
        Storage::disk('public')->put($previousAvatarPath, 'old image');
        $user = User::factory()->create([
            'avatar_url' => $previousAvatarPath,
        ]);
        $token = $user->createToken('profile-test')->plainTextToken;
        $imageContents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',
            true
        );
        $this->assertIsString($imageContents);

        $response = $this->withToken($token)
            ->withHeader('Accept', 'application/json')
            ->post('/api/profile', [
                '_method' => 'PUT',
                'name' => 'Nama Baru',
                'phone' => '0822222222',
                'avatar_file' => UploadedFile::fake()->createWithContent('avatar.png', $imageContents),
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Nama Baru')
            ->assertJsonPath('phone', '0822222222');

        $avatarPath = $response->json('avatar_url');
        $this->assertIsString($avatarPath);
        $this->assertStringStartsWith('profile/avatars/', $avatarPath);
        Storage::disk('public')->assertExists($avatarPath);
        Storage::disk('public')->assertMissing($previousAvatarPath);
    }

    public function test_authenticated_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password',
        ]);
        $token = $user->createToken('profile-test')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/profile/password', [
                'current_password' => 'current-password',
                'new_password' => 'replacement-password',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Password berhasil diperbarui.');

        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
    }

    public function test_change_password_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password',
        ]);
        $token = $user->createToken('profile-test')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/profile/password', [
                'current_password' => 'incorrect-password',
                'new_password' => 'replacement-password',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Password saat ini tidak sesuai.');

        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }
}
