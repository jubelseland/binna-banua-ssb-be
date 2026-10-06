<?php

use App\Filament\App\Resources\AchievementTypes\Pages\ManageAchievementTypes;
use App\Filament\App\Resources\PlayerAchievements\Pages\ManagePlayerAchievements;
use App\Filament\App\Resources\PlayerAchievements\PlayerAchievementResource;
use App\Models\AchievementType;
use App\Models\PlayerAchievement;
use App\Models\Role;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('prestasi dapat diedit dari tabel', function (): void {
    $achievement = PlayerAchievement::factory()->create(['tenant_id' => $this->tenant->id]);
    $achievement->student()->update(['tenant_id' => $this->tenant->id]);
    $achievement->achievementType()->update(['tenant_id' => $this->tenant->id]);
    $achievement->refresh();

    Livewire::actingAs($this->admin)
        ->test(ManagePlayerAchievements::class)
        ->assertTableActionVisible('edit', $achievement)
        ->callAction(TestAction::make('edit')->table($achievement), [
            'type' => $achievement->type,
            'student_id' => $achievement->student_id,
            'achievement_type_id' => $achievement->achievement_type_id,
            'title' => 'Prestasi Diperbarui',
            'achievement_date' => $achievement->achievement_date->toDateString(),
        ])
        ->assertHasNoTableActionErrors();

    expect($achievement->fresh()->title)->toBe('Prestasi Diperbarui');
});

test('prestasi dapat dihapus dari tabel', function (): void {
    $achievement = PlayerAchievement::factory()->create(['tenant_id' => $this->tenant->id]);

    Livewire::actingAs($this->admin)
        ->test(ManagePlayerAchievements::class)
        ->assertTableActionVisible('delete', $achievement)
        ->callAction(TestAction::make('delete')->table($achievement))
        ->assertNotified();

    expect(PlayerAchievement::query()->find($achievement->getKey()))->toBeNull();
});

test('prestasi dapat dihapus secara bulk dari tabel', function (): void {
    $achievements = PlayerAchievement::factory()->count(2)->create([
        'tenant_id' => $this->tenant->id,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManagePlayerAchievements::class)
        ->assertTableBulkActionExists('deleteAchievements')
        ->callTableBulkAction('deleteAchievements', $achievements)
        ->assertNotified('Menghapus 2 dari 2 prestasi');

    expect(PlayerAchievement::query()->whereKey($achievements->pluck('id'))->exists())->toBeFalse();
});

test('data prestasi eager loads every relationship used by the table', function (): void {
    $achievement = PlayerAchievement::factory()->create(['tenant_id' => $this->tenant->id]);
    $achievement->student()->update(['tenant_id' => $this->tenant->id]);
    $achievement->achievementType()->update(['tenant_id' => $this->tenant->id]);

    $record = PlayerAchievementResource::getEloquentQuery()
        ->whereKey($achievement->getKey())
        ->firstOrFail();

    expect($record->relationLoaded('achievementType'))->toBeTrue()
        ->and($record->relationLoaded('squad'))->toBeTrue()
        ->and($record->student?->relationLoaded('squadMemberships'))->toBeTrue()
        ->and($record->student?->squadMemberships->every(fn (StudentSquadMembership $membership): bool => $membership->status === StudentSquadMembership::STATUS_ACTIVE))->toBeTrue();
});

test('jenis prestasi delete action is disabled when achievements are related', function (): void {
    $freeType = AchievementType::factory()->create(['tenant_id' => $this->tenant->id]);
    $usedType = AchievementType::factory()->create(['tenant_id' => $this->tenant->id]);
    PlayerAchievement::factory()->create([
        'tenant_id' => $this->tenant->id,
        'achievement_type_id' => $usedType->id,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManageAchievementTypes::class)
        ->assertTableActionEnabled('delete', $freeType)
        ->assertTableActionDisabled('delete', $usedType);
});

test('jenis prestasi can be filtered by active status', function (): void {
    $activeType = AchievementType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Prestasi Aktif',
        'is_active' => true,
    ]);
    $inactiveType = AchievementType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Prestasi Nonaktif',
        'is_active' => false,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManageAchievementTypes::class)
        ->assertTableFilterExists('is_active')
        ->assertCanSeeTableRecords([$activeType, $inactiveType])
        ->filterTable('is_active', '1')
        ->assertCanSeeTableRecords([$activeType])
        ->assertCanNotSeeTableRecords([$inactiveType])
        ->filterTable('is_active', '0')
        ->assertCanSeeTableRecords([$inactiveType])
        ->assertCanNotSeeTableRecords([$activeType]);
});
