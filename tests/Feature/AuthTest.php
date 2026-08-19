<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

it('logs in with valid credentials', function (): void {
    $user = User::factory()->create([
        'email' => 'admin@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@ssb.id',
        'password' => 'rahasia123',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Login berhasil')
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonPath('data.user.role', 'admin');

    expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
});

it('rejects invalid login payload', function (): void {
    $this->postJson('/api/v1/auth/login', [
        'email' => 'bukan-email',
        'password' => '',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'VALIDATION_ERROR')
        ->assertJsonPath('errors.email.0', 'Format email tidak valid');
});

it('rejects wrong password', function (): void {
    User::factory()->create([
        'email' => 'admin@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@ssb.id',
        'password' => 'salah',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'VALIDATION_ERROR');
});

it('rejects inactive accounts', function (): void {
    User::factory()->inactive()->create([
        'email' => 'admin@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@ssb.id',
        'password' => 'rahasia123',
    ])
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE');
});

it('returns the authenticated profile', function (): void {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/auth/me')
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.tenant_id', $user->tenant_id);
});

it('requires a token for the profile endpoint', function (): void {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'UNAUTHENTICATED');
});

it('revokes tokens on logout', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('pwa')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertSuccessful()
        ->assertJsonPath('message', 'Logout berhasil');

    expect($user->tokens()->count())->toBe(0);
});
