<?php

use App\Filament\App\Resources\Squads\Pages\ManageSquads;
use App\Models\AgeClass;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('squad create form generates code on name blur without type error and preserves code on edit', function (): void {
    $ageClass = AgeClass::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Usia 12',
        'age' => 12,
        'is_active' => true,
    ]);
    $nextAgeClass = AgeClass::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Usia 13',
        'age' => 13,
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageSquads::class)
        ->mountAction(CreateAction::class)
        ->set('mountedActions.0.data.age_class_id', $ageClass->id)
        ->set('mountedActions.0.data.name', '  Tim Utama  ');

    $generatedCode = $component->get('mountedActions.0.data.code');

    expect($generatedCode)
        ->toBeString()
        ->not->toBeEmpty()
        ->toStartWith('tim_utama_');

    $component
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified();

    $squad = Squad::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('name', 'Tim Utama')
        ->firstOrFail();

    expect($squad)
        ->age_class_id->toBe($ageClass->id)
        ->code->toBe($generatedCode)
        ->is_active->toBeTrue();

    Livewire::actingAs($this->admin)
        ->test(ManageSquads::class)
        ->callTableAction('edit', $squad, data: [
            'age_class_id' => $nextAgeClass->id,
            'name' => '  Tim Utama A  ',
            'code' => $generatedCode,
            'is_active' => false,
        ])
        ->assertHasNoTableActionErrors()
        ->assertNotified();

    expect($squad->fresh())
        ->age_class_id->toBe($nextAgeClass->id)
        ->name->toBe('Tim Utama A')
        ->code->toBe($generatedCode)
        ->is_active->toBeFalse();
});

test('squad form validates required fields, name bounds, and duplicate code', function (): void {
    $ageClass = AgeClass::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_active' => true,
    ]);
    $existingSquad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $ageClass->id,
        'code' => 'tim_existing_01',
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManageSquads::class)
        ->callAction(CreateAction::class, [
            'age_class_id' => null,
            'name' => '   ',
            'code' => null,
            'is_active' => true,
        ])
        ->assertHasActionErrors([
            'age_class_id' => 'required',
            'name' => 'required',
            'code' => 'required',
        ]);

    Livewire::actingAs($this->admin)
        ->test(ManageSquads::class)
        ->callAction(CreateAction::class, [
            'age_class_id' => $ageClass->id,
            'name' => 'A',
            'code' => 'invalid code!',
            'is_active' => true,
        ])
        ->assertHasActionErrors([
            'name' => 'min',
            'code' => 'alpha_dash',
        ]);

    Livewire::actingAs($this->admin)
        ->test(ManageSquads::class)
        ->callAction(CreateAction::class, [
            'age_class_id' => $ageClass->id,
            'name' => str_repeat('a', 101),
            'code' => $existingSquad->code,
            'is_active' => true,
        ])
        ->assertHasActionErrors([
            'name' => 'max',
            'code' => 'Kode tim sudah digunakan.',
        ]);
});
