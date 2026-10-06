<?php

use App\Filament\App\Resources\BillTypes\BillTypeResource;
use App\Filament\App\Resources\BillTypes\Pages\ManageBillTypes;
use App\Models\BillType;
use App\Models\FinanceBill;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Width;
use Filament\Support\RawJs;
use Filament\Tables\Enums\FiltersLayout;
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
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('bill type default amount uses Indonesian rupiah formatting', function (): void {
    $defaultAmount = collect(BillTypeResource::formComponents())
        ->first(fn (object $component): bool => $component->getName() === 'default_amount');

    expect($defaultAmount)
        ->toBeInstanceOf(TextInput::class)
        ->and($defaultAmount->getPrefixLabel())->toBe('Rp')
        ->and($defaultAmount->getMask())->toBeInstanceOf(RawJs::class)
        ->and($defaultAmount->getStripCharacters())->toBe(['.'])
        ->and($defaultAmount->isNumeric())->toBeTrue()
        ->and($defaultAmount->getMinValue())->toBe(0);
});

test('bill types can be filtered by status and billing cycle', function (): void {
    $activeMonthly = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Iuran Bulanan Aktif',
        'billing_cycle' => 'monthly',
        'is_active' => true,
    ]);
    $inactiveMonthly = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Iuran Bulanan Nonaktif',
        'billing_cycle' => 'monthly',
        'is_active' => false,
    ]);
    $activeYearly = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Iuran Tahunan Aktif',
        'billing_cycle' => 'yearly',
        'is_active' => true,
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageBillTypes::class)
        ->assertTableFilterExists('is_active')
        ->assertTableFilterExists('billing_cycle')
        ->filterTable('billing_cycle', 'monthly')
        ->assertCanSeeTableRecords([$activeMonthly, $inactiveMonthly])
        ->assertCanNotSeeTableRecords([$activeYearly])
        ->filterTable('is_active', '0')
        ->assertCanSeeTableRecords([$inactiveMonthly])
        ->assertCanNotSeeTableRecords([$activeMonthly]);

    expect($component->instance()->getTable()->getFiltersLayout())->toBe(FiltersLayout::Modal)
        ->and($component->instance()->getTable()->getFiltersFormWidth())->toBe(Width::Large);
});

test('bill type delete action is disabled when it has related finance data', function (): void {
    $freeType = BillType::factory()->create(['tenant_id' => $this->tenant->id]);
    $usedType = BillType::factory()->create(['tenant_id' => $this->tenant->id]);
    FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'bill_type_id' => $usedType->id,
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageBillTypes::class)
        ->assertTableActionEnabled('delete', $freeType)
        ->assertTableActionDisabled('delete', $usedType);
    $record = $component->instance()->getTableRecords()->firstWhere('id', $usedType->id);

    expect($usedType->hasRelatedRecords())->toBeTrue()
        ->and(array_key_exists('finance_bills_count', $record->getAttributes()))->toBeTrue()
        ->and(BillTypeResource::canDelete($usedType))->toBeFalse()
        ->and(fn (): ?bool => $usedType->delete())->toThrow(LogicException::class, 'Jenis tagihan tidak dapat dihapus');
});

test('bill type without related data can be deleted', function (): void {
    $billType = BillType::factory()->create(['tenant_id' => $this->tenant->id]);

    Livewire::actingAs($this->admin)
        ->test(ManageBillTypes::class)
        ->callAction(TestAction::make('delete')->table($billType))
        ->assertNotified();

    expect(BillType::query()->find($billType->getKey()))->toBeNull();
});

test('bill types support bulk deletion and skip types with related finance data', function (): void {
    $freeType = BillType::factory()->create(['tenant_id' => $this->tenant->id]);
    $usedType = BillType::factory()->create(['tenant_id' => $this->tenant->id]);
    FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'bill_type_id' => $usedType->id,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManageBillTypes::class)
        ->assertTableBulkActionExists('deleteBillTypes')
        ->callTableBulkAction('deleteBillTypes', collect([$usedType, $freeType]))
        ->assertNotified('Menghapus 1 dari 2 jenis tagihan');

    expect(BillType::query()->whereKey($usedType->id)->exists())->toBeTrue()
        ->and(BillType::query()->whereKey($freeType->id)->exists())->toBeFalse();
});
