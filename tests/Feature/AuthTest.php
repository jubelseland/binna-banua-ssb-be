<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->withoutMiddleware(ThrottleRequests::class);
});

it('logs in a pelatih with the identity payload and a device session', function (): void {
    $user = User::factory()->pelatih()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($user, 'pelatih');

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Android Samsung',
        'platform' => 'android',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Login berhasil')
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonPath('data.roles.0', 'pelatih')
        ->assertJsonPath('data.profiles.employee', null)
        ->assertJsonPath('data.device_session.device_name', 'Android Samsung')
        ->assertJsonPath('data.device_session.platform', 'android');

    expect($response->json('data.token'))->toBeString()->not->toBeEmpty()
        ->and($response->json('data.permissions'))->toContain('coach.schedule.view')
        ->and($user->fresh()->last_login_at)->not->toBeNull()
        ->and($user->deviceSessions()->whereNull('revoked_at')->count())->toBe(1);
});

it('rejects invalid login payload', function (): void {
    $this->postJson('/api/v1/auth/login', [
        'email' => 'bukan-email',
        'password' => '',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'VALIDATION_ERROR')
        ->assertJsonPath('errors.email.0', 'Format email tidak valid')
        ->assertJsonPath('errors.device_name.0', 'Nama perangkat wajib diisi');
});

it('rejects wrong password', function (): void {
    User::factory()->pelatih()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'salah',
        'device_name' => 'Chrome',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'VALIDATION_ERROR');
});

it('rejects inactive accounts', function (): void {
    User::factory()->pelatih()->inactive()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Chrome',
    ])
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE')
        ->assertJsonPath('message', 'Akun tidak aktif');
});

it('rejects admin accounts from pwa login', function (): void {
    User::factory()->create([
        'email' => 'admin@ssb.id',
        'password' => Hash::make('rahasia123'),
        'role' => UserRole::Admin,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'admin@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Chrome',
    ])
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE')
        ->assertJsonPath('message', 'Akun admin hanya dapat digunakan di panel web, bukan PWA');
});

it('returns the authenticated identity profile', function (): void {
    $user = User::factory()->pelatih()->create();
    assignIdentityRole($user, 'pelatih');

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/auth/me');

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonPath('data.user.tenant_id', $user->tenant_id)
        ->assertJsonPath('data.roles.0', 'pelatih')
        ->assertJsonPath('data.device_session', null);

    expect($response->json('data'))->not->toHaveKey('token');
});

it('requires a token for the profile endpoint', function (): void {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'UNAUTHENTICATED');
});

it('revokes only the current device token on logout', function (): void {
    $user = User::factory()->pelatih()->create();
    assignIdentityRole($user, 'pelatih');
    $current = $user->createToken('phone');
    $other = $user->createToken('tablet');

    $this->withToken($current->plainTextToken)
        ->postJson('/api/v1/auth/logout')
        ->assertSuccessful()
        ->assertJsonPath('message', 'Logout berhasil');

    expect($user->tokens()->pluck('name')->all())->toBe(['tablet'])
        ->and($user->tokens()->whereKey($current->accessToken->id)->exists())->toBeFalse()
        ->and($user->tokens()->whereKey($other->accessToken->id)->exists())->toBeTrue();
});
