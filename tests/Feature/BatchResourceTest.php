<?php

use App\Enums\AgeCategory;
use App\Filament\App\Resources\Batches\BatchResource;
use App\Filament\App\Resources\Batches\Pages\ManageBatches;
use App\Models\Batch;
use App\Models\Coach;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

it('lists batches for the current tenant only', function (): void {
    Batch::factory()->recycle($this->user->tenant)->create(['name' => 'Kelompok Sendiri Unique']);

    Filament::setTenant(null);
    Batch::factory()->create(['name' => 'Kelompok Orang Lain Unique']);
    Filament::setTenant($this->user->tenant);

    $this->get(BatchResource::getUrl(panel: 'ssb', tenant: $this->user->tenant))
        ->assertSuccessful()
        ->assertSee('Kelompok Sendiri Unique')
        ->assertDontSee('Kelompok Orang Lain Unique');
});

it('can search batches by name', function (): void {
    $match = Batch::factory()->recycle($this->user->tenant)->create(['name' => 'U-10 Pagi']);
    $other = Batch::factory()->recycle($this->user->tenant)->create(['name' => 'U-12 Sore']);

    Livewire::test(ManageBatches::class)
        ->searchTable('Pagi')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('can filter batches by age category', function (): void {
    $ku10 = Batch::factory()->recycle($this->user->tenant)->create(['age_category' => AgeCategory::Ku10]);
    $ku12 = Batch::factory()->recycle($this->user->tenant)->create(['age_category' => AgeCategory::Ku12]);

    Livewire::test(ManageBatches::class)
        ->filterTable('age_category', AgeCategory::Ku10->value)
        ->assertCanSeeTableRecords([$ku10])
        ->assertCanNotSeeTableRecords([$ku12]);
});

it('can create a batch for the current tenant', function (): void {
    Livewire::test(ManageBatches::class)
        ->callAction(CreateAction::class, [
            'name' => 'U-10 Pagi',
            'age_category' => AgeCategory::Ku10,
            'description' => 'Latihan pagi',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect(Batch::query()->where([
        'tenant_id' => $this->user->tenant_id,
        'name' => 'U-10 Pagi',
        'age_category' => AgeCategory::Ku10,
    ])->exists())->toBeTrue();
});

it('validates batch create data', function (array $data, array $errors): void {
    Livewire::test(ManageBatches::class)
        ->callAction(CreateAction::class, [
            'name' => 'U-10 Pagi',
            'age_category' => AgeCategory::Ku10,
            ...$data,
        ])
        ->assertHasFormErrors($errors)
        ->assertNotNotified();
})->with([
    'name is required' => [['name' => null], ['name' => 'required']],
    'name is max 100 characters' => [['name' => Str::random(101)], ['name' => 'max']],
    'age category is required' => [['age_category' => null], ['age_category' => 'required']],
]);

it('can create a batch with a coach', function (): void {
    $coach = Coach::factory()->recycle($this->user->tenant)->create([
        'name' => 'Pelatih Utama',
    ]);

    Livewire::test(ManageBatches::class)
        ->callAction(CreateAction::class, [
            'name' => 'U-10 Pagi',
            'age_category' => AgeCategory::Ku10,
            'coach_id' => $coach->id,
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect(Batch::query()->where([
        'tenant_id' => $this->user->tenant_id,
        'name' => 'U-10 Pagi',
        'coach_id' => $coach->id,
    ])->exists())->toBeTrue();
});

it('shows coaches when searching the coach assignment field', function (): void {
    $coach = Coach::factory()->recycle($this->user->tenant)->create([
        'name' => 'Pelatih Pagi',
    ]);

    $livewire = Livewire::test(ManageBatches::class)
        ->mountAction(CreateAction::class);
    $schemaMethod = new ReflectionMethod($livewire->instance(), 'getMountedActionSchema');
    $schemaMethod->setAccessible(true);
    $coachSelect = $schemaMethod->invoke($livewire->instance())
        ->getComponentByStatePath('coach_id');

    expect($coachSelect)->not->toBeNull()
        ->and($coachSelect->getSearchResults('Pelatih Pagi'))
        ->toHaveKey($coach->id);
});

it('uses the U-19 age category label', function (): void {
    expect(AgeCategory::Ku19->value)->toBe('U-19')
        ->and(collect(AgeCategory::cases())->pluck('value')->all())
        ->not->toContain('KU-19');
});

it('can edit a batch', function (): void {
    $batch = Batch::factory()->recycle($this->user->tenant)->create();

    Livewire::test(ManageBatches::class)
        ->callAction(TestAction::make(EditAction::class)->table($batch), [
            'name' => 'U-12 Sore',
            'age_category' => AgeCategory::Ku12,
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect($batch->fresh())
        ->name->toBe('U-12 Sore')
        ->age_category->toBe(AgeCategory::Ku12);
});

it('can delete a batch', function (): void {
    $batch = Batch::factory()->recycle($this->user->tenant)->create();

    Livewire::test(ManageBatches::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($batch))
        ->assertNotified();

    expect(Batch::query()->whereKey($batch)->exists())->toBeFalse();
});
