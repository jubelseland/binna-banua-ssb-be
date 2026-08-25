<?php

use App\Enums\UserRole;
use App\Filament\App\Resources\Coaches\CoachResource;
use App\Filament\App\Resources\Coaches\Pages\ListCoaches;
use App\Models\Coach;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

it('lists coaches for the current tenant only', function (): void {
    $coach = Coach::factory()->create(['tenant_id' => $this->user->tenant_id]);
    $otherTenant = Tenant::factory()->create();
    Filament::setTenant(null);
    $otherTenantCoach = Coach::factory()->create(['tenant_id' => $otherTenant->id]);
    Filament::setTenant($this->user->tenant);

    $this->get(CoachResource::getUrl(panel: 'ssb', tenant: $this->user->tenant))
        ->assertSuccessful()
        ->assertSee($coach->name)
        ->assertDontSee($otherTenantCoach->name);
});

it('can create a coach from a pelatih account', function (): void {
    $coachUser = User::factory()->create([
        'tenant_id' => $this->user->tenant_id,
        'role' => UserRole::Pelatih,
        'name' => 'Akun Pelatih',
    ]);

    Livewire::test(ListCoaches::class)
        ->callAction(CreateAction::class, [
            'user_id' => $coachUser->id,
            'name' => 'Pelatih Baru',
            'specialization' => 'Teknik dasar',
            'phone' => '081234567890',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect(Coach::query()->where([
        'tenant_id' => $this->user->tenant_id,
        'user_id' => $coachUser->id,
        'name' => 'Pelatih Baru',
    ])->exists())->toBeTrue();
});

it('can edit and delete a coach', function (): void {
    $coach = Coach::factory()->create(['tenant_id' => $this->user->tenant_id]);

    Livewire::test(ListCoaches::class)
        ->callAction(TestAction::make(EditAction::class)->table($coach), [
            'name' => 'Pelatih Diperbarui',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect($coach->fresh()->name)->toBe('Pelatih Diperbarui');

    Livewire::test(ListCoaches::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($coach))
        ->assertNotified();

    expect(Coach::query()->whereKey($coach)->exists())->toBeFalse();
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
