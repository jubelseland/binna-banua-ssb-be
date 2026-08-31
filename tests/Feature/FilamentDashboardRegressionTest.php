<?php

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;

test('tenant dashboard keeps the protected visual shell and renders canonical data', function (): void {
    $tenant = Tenant::factory()->create();
    $role = Role::query()->create([
        'tenant_id' => $tenant->id,
        'code' => 'admin',
        'name' => 'Administrator',
        'is_system' => true,
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->roles()->attach($role->id);

    $response = $this->actingAs($user)->get('/app/' . $tenant->slug . '/dashboard');

    $response->assertOk()
        ->assertSee('Ringkasan operasional')
        ->assertSee('Ringkasan Operasional')
        ->assertSee('Agenda latihan hari ini');
});

test('student actor cannot enter the tenant web panel', function (): void {
    $tenant = Tenant::factory()->create();
    $student = User::factory()->asStudent()->create(['tenant_id' => $tenant->id]);

    $response = $this->actingAs($student)->get('/app/' . $tenant->slug . '/dashboard');

    $response->assertForbidden();
});
