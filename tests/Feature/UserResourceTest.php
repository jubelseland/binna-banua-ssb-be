<?php

use App\Enums\UserRole;
use App\Filament\App\Resources\Users\Pages\ManageUsers;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

it('lists only users from the current tenant', function (): void {
    $currentTenantUser = User::factory()->for($this->user->tenant, 'tenant')->create([
        'name' => 'Pengguna Tenant Aktif',
    ]);
    $otherTenant = Tenant::factory()->create();
    $otherTenantUser = User::factory()->create([
        'name' => 'Pengguna Tenant Lain',
    ]);
    $otherTenantUser->update(['tenant_id' => $otherTenant->getKey()]);

    Livewire::test(ManageUsers::class)
        ->assertCanSeeTableRecords([$currentTenantUser])
        ->assertCanNotSeeTableRecords([$otherTenantUser]);
});

it('creates a user in the current tenant with an assigned role', function (): void {
    Livewire::test(ManageUsers::class)
        ->callAction(CreateAction::class, [
            'name' => 'Pelatih Baru',
            'username' => 'pelatih-baru',
            'email' => 'pelatih.baru@example.com',
            'phone' => '081234567890',
            'password' => 'password-rahasia',
            'role' => UserRole::Pelatih,
            'is_active' => true,
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    $createdUser = User::query()->where('email', 'pelatih.baru@example.com')->firstOrFail();

    expect($createdUser->tenant_id)->toBe($this->user->tenant_id)
        ->and($createdUser->role)->toBe(UserRole::Pelatih)
        ->and($createdUser->is_active)->toBeTrue()
        ->and(password_verify('password-rahasia', $createdUser->password))->toBeTrue();
});

it('can change a user role from the tenant panel', function (): void {
    $managedUser = User::factory()->recycle($this->user->tenant)->create([
        'role' => UserRole::Siswa,
    ]);

    Livewire::test(ManageUsers::class)
        ->callAction(TestAction::make(EditAction::class)->table($managedUser), [
            'role' => UserRole::OrangTua,
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect($managedUser->fresh()->role)->toBe(UserRole::OrangTua);
});

it('does not create a user without the required fields', function (): void {
    Livewire::test(ManageUsers::class)
        ->callAction(CreateAction::class, [
            'name' => null,
            'username' => null,
            'email' => 'not-an-email',
            'role' => null,
        ])
        ->assertHasFormErrors([
            'name' => 'required',
            'username' => 'required',
            'email' => 'email',
            'password' => 'required',
            'role' => 'required',
        ])
        ->assertNotNotified();
});
