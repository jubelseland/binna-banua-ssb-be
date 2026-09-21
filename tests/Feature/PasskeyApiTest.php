<?php

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::factory()->create();
    $this->seed(SystemRoleSeeder::class);
});

test('sanctum api tokens expire after one hour', function (): void {
    expect(config('sanctum.expiration'))->toBe(60);
});

test('authenticated users receive platform passkey registration options', function (): void {
    $user = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);

    $this->withToken($user->createToken('passkey-options')->plainTextToken)
        ->postJson('/api/v1/auth/passkeys/register/options')
        ->assertSuccessful()
        ->assertJsonPath('data.authenticatorSelection.authenticatorAttachment', 'platform')
        ->assertJsonPath('data.authenticatorSelection.userVerification', 'required')
        ->assertJsonPath('data.authenticatorSelection.residentKey', 'preferred')
        ->assertJsonPath('data.rp.name', 'Binna Banua FC')
        ->assertJsonPath('data.challenge', fn (mixed $challenge): bool => is_string($challenge) && $challenge !== '');
});

test('guest users receive discoverable passkey login options with required verification', function (): void {
    $this->postJson('/api/v1/auth/passkeys/login/options')
        ->assertSuccessful()
        ->assertJsonPath('data.userVerification', 'required')
        ->assertJsonPath('data.allowCredentials', [])
        ->assertJsonPath('data.rpId', config('passkeys.relying_party.id'))
        ->assertJsonPath('data.challenge', fn (mixed $challenge): bool => is_string($challenge) && $challenge !== '');
});

test('logout only revokes the current api token', function (): void {
    $user = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $currentToken = $user->createToken('current')->plainTextToken;
    $otherToken = $user->createToken('other')->plainTextToken;

    $this->withToken($currentToken)
        ->postJson('/api/v1/auth/logout')
        ->assertSuccessful();

    expect($user->tokens()->where('name', 'current')->exists())->toBeFalse()
        ->and($user->tokens()->where('name', 'other')->exists())->toBeTrue()
        ->and($otherToken)->toBeString();
});
