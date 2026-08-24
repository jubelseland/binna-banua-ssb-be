<?php

use App\Filament\App\Resources\Tournaments\Pages\ListTournaments;
use App\Models\Tenant;
use App\Models\Tournament;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

it('can create a tournament in the current tenant panel', function (): void {
    Livewire::test(ListTournaments::class)
        ->callAction(CreateAction::class, [
            'name' => 'Piala SSB U-12',
            'location' => 'Stadion Utama',
            'age_category' => 'U-12',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-03',
            'status' => 'upcoming',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect(Tournament::query()->where([
        'tenant_id' => $this->user->tenant_id,
        'name' => 'Piala SSB U-12',
    ])->exists())->toBeTrue();
});

it('lists only the current tenant tournaments', function (): void {
    $tournament = Tournament::factory()->create(['tenant_id' => $this->user->tenant_id]);

    Filament::setTenant(null);
    $otherTenant = Tenant::factory()->create();
    $otherTournament = Tournament::factory()->create(['tenant_id' => $otherTenant->id]);
    Filament::setTenant($this->user->tenant);

    Livewire::test(ListTournaments::class)
        ->assertCanSeeTableRecords([$tournament])
        ->assertCanNotSeeTableRecords([$otherTournament]);
});
