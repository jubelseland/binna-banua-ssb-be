<?php

use App\Models\Tenant;
use App\Models\User;
use App\Support\PasskeyCeremonyStore;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Spatie\LaravelPasskeys\Models\Passkey;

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
        ->assertJsonPath('data.pubKeyCredParams.0.type', 'public-key')
        ->assertJsonPath('data.pubKeyCredParams.0.alg', -7)
        ->assertJsonPath('data.pubKeyCredParams.1.type', 'public-key')
        ->assertJsonPath('data.pubKeyCredParams.1.alg', -257)
        ->assertJsonPath('data.rp.name', 'Binna Banua FC')
        ->assertJsonPath('data.challenge', fn (mixed $challenge): bool => is_string($challenge) && $challenge !== '');
});

test('identified users receive their registered passkey in login options', function (): void {
    $user = User::factory()->asStudent()->create([
        'tenant_id' => $this->tenant->id,
        'email' => 'fahad@ssb.test',
    ]);
    $passkey = Passkey::factory()->create(['authenticatable_id' => $user->id]);

    $response = $this->postJson('/api/v1/auth/passkeys/login/options', [
        'login' => 'fahad@ssb.test',
    ])
        ->assertSuccessful()
        ->assertJsonCount(1, 'data.allowCredentials')
        ->assertJsonPath('data.allowCredentials.0.type', 'public-key');

    expect($response->json('data.allowCredentials.0.id'))
        ->toBe(Base64UrlSafe::encodeUnpadded($passkey->data->publicKeyCredentialId));
});

test('passkey authentication challenges use a non-array cache and are consumed once', function (): void {
    config([
        'passkeys.ceremony_cache_store' => 'array',
        'passkeys.ceremony_fallback_cache_store' => 'file',
        'passkeys.ceremony_ttl' => 5,
    ]);

    $challenge = Str::random();
    $encodedChallenge = Base64UrlSafe::encodeUnpadded($challenge);
    $options = json_encode(['challenge' => $encodedChallenge], JSON_THROW_ON_ERROR);
    $credential = json_encode([
        'response' => [
            'clientDataJSON' => Base64UrlSafe::encodeUnpadded(json_encode(
                ['challenge' => $encodedChallenge],
                JSON_THROW_ON_ERROR,
            )),
        ],
    ], JSON_THROW_ON_ERROR);
    $store = app(PasskeyCeremonyStore::class);

    $store->putAuthenticationOptions($options);

    expect($store->pullAuthenticationOptions($credential))->toBe($options)
        ->and($store->pullAuthenticationOptions($credential))->toBeNull();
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
