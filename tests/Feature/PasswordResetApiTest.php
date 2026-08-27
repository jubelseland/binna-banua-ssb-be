<?php

use App\Models\DeviceSession;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('returns a local password reset token without sending an external notification', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => $user->email,
    ])
        ->assertOk()
        ->assertJsonPath('message', 'Token reset password dibuat untuk penggunaan lokal')
        ->assertJsonPath('data.token', fn (mixed $token): bool => is_string($token) && $token !== '');

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'tidak-terdaftar@example.com',
    ])
        ->assertOk()
        ->assertJsonPath('message', 'Token reset password dibuat untuk penggunaan lokal')
        ->assertJsonPath('data', null);
});

it('resets the password and revokes existing api tokens and device sessions', function (): void {
    $user = User::factory()->pelatih()->create(['password' => Hash::make('password-lama')]);
    $user->createToken('pwa');
    DeviceSession::factory()->create([
        'user_id' => $user->id,
        'device_name' => 'Chrome',
    ]);

    $response = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => $user->email,
    ])->assertOk();

    $token = $response->json('data.token');

    expect($token)->toBeString()->not->toBeEmpty();

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'password-baru',
        'password_confirmation' => 'password-baru',
    ])
        ->assertOk()
        ->assertJsonPath('message', 'Password berhasil direset');

    expect(Hash::check('password-baru', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->tokens)->toHaveCount(0)
        ->and($user->deviceSessions()->whereNull('revoked_at')->count())->toBe(0);
});

it('rejects an invalid password reset token', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'password-baru',
        'password_confirmation' => 'password-baru',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR');
});

it('validates forgot and reset password payloads', function (): void {
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'invalid'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => 'invalid',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['token', 'email', 'password']);
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
