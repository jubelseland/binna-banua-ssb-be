<?php

use App\Exceptions\ApiException;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->student = User::factory()->asStudent()->create([
        'tenant_id' => $this->tenant->id,
        'email' => 'siswa.actor@ssb.test',
    ]);
});

test('login with an actor the user lacks is rejected without issuing a token', function (string $actor): void {
    $this->postJson('/api/v1/auth/login', [
        'login' => 'siswa.actor@ssb.test',
        'password' => 'password',
        'active_actor' => $actor,
    ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'INVALID_ACTOR_CONTEXT')
        ->assertJsonMissingPath('data.token');

    expect(PersonalAccessToken::query()->where('tokenable_id', $this->student->id)->count())->toBe(0)
        ->and($this->student->fresh()->last_login_at)->toBeNull();
})->with(['coach', 'employee', 'admin']);

test('login with an owned actor or without an actor issues one token', function (?string $actor): void {
    $this->postJson('/api/v1/auth/login', array_filter([
        'login' => 'siswa.actor@ssb.test',
        'password' => 'password',
        'active_actor' => $actor,
    ]))
        ->assertSuccessful()
        ->assertJsonPath('data.active_actor', 'student');

    expect(PersonalAccessToken::query()->where('tokenable_id', $this->student->id)->count())->toBe(1);
})->with(['student' => 'student', 'no actor' => null]);

test('a wrong password is rejected before the actor is checked', function (): void {
    $this->postJson('/api/v1/auth/login', [
        'login' => 'siswa.actor@ssb.test',
        'password' => 'salah-sekali',
        'active_actor' => 'coach',
    ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'VALIDATION_ERROR');
});

test('passkey login with an actor the user lacks issues no token', function (): void {
    expect(fn () => app(AuthService::class)->loginWithPasskey($this->student, 'coach'))
        ->toThrow(fn (ApiException $exception) => expect($exception->errorCode)->toBe('INVALID_ACTOR_CONTEXT'));

    expect(PersonalAccessToken::query()->where('tokenable_id', $this->student->id)->count())->toBe(0);

    expect(app(AuthService::class)->loginWithPasskey($this->student, 'student')['token'])->toBeString();
});
