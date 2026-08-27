<?php

use App\Models\User;
use Database\Seeders\IdentitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

uses(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->actingAs(User::factory()->create()))
    ->in('Filament');

function assignIdentityRole(User $user, string $roleName): void
{
    (new IdentitySeeder)->assignRole($user, $roleName);
}

function asDeviceToken(mixed $token): TestCase
{
    expect($token)->toBeString()->not->toBeEmpty();

    $test = test();
    $test->flushHeaders();
    $test->flushSession();
    app('auth')->forgetGuards();

    return $test->withToken((string) $token);
}
