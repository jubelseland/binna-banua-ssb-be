<?php

use App\Filament\App\Resources\FinanceBillQris\FinanceBillQrisResource;
use App\Filament\App\Resources\FinanceBillQris\Pages\ManageFinanceBillQris;
use App\Models\FinanceBillQris;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
});

test('student can get the bill qris image for their tenant', function (): void {
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    FinanceBillQris::query()->create([
        'tenant_id' => $this->tenant->id,
        'photo_qris' => 'finance/bill-qris/qris.webp',
    ]);

    $this->withToken($student->createToken('bill-qris')->plainTextToken)
        ->getJson('/api/v1/pwa/student/bill-payment/qris')
        ->assertOk()
        ->assertJsonPath('data.photo_qris', fn (mixed $photo): bool => is_string($photo) && str_contains($photo, 'qris.webp'));
});

test('student cannot get another tenant bill qris image', function (): void {
    $tenant = Tenant::factory()->create();
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    FinanceBillQris::query()->create([
        'tenant_id' => $tenant->id,
        'photo_qris' => 'finance/bill-qris/other.webp',
    ]);

    $this->withToken($student->createToken('bill-qris-tenant')->plainTextToken)
        ->getJson('/api/v1/pwa/student/bill-payment/qris')
        ->assertOk()
        ->assertJsonPath('data.photo_qris', null);
});

test('student payment methods keep qris active and hide btn va', function (): void {
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);

    $this->withToken($student->createToken('bill-payment-methods')->plainTextToken)
        ->getJson('/api/v1/pwa/student/payment-methods')
        ->assertOk()
        ->assertJsonFragment(['code' => 'qris', 'name' => 'QRIS'])
        ->assertJsonMissing(['code' => 'va']);

    expect(PaymentMethod::query()->where('tenant_id', $this->tenant->id)->where('code', 'va')->value('is_active'))->toBeFalse();
});

test('admin can manage one bill qris configuration per tenant', function (): void {
    Storage::fake('s3');
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $qris = FinanceBillQris::query()->create([
        'tenant_id' => $this->tenant->id,
        'photo_qris' => 'finance/bill-qris/current.webp',
    ]);
    Storage::disk('s3')->put('finance/bill-qris/current.webp', 'image');

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    Livewire::actingAs($admin)
        ->test(ManageFinanceBillQris::class)
        ->assertCanSeeTableRecords([$qris])
        ->assertTableActionVisible('edit', $qris)
        ->assertTableActionVisible('delete', $qris);

    expect(FinanceBillQrisResource::getNavigationLabel())->toBe('QRIS Tagihan')
        ->and(FinanceBillQrisResource::getNavigationGroup())->toBe('Keuangan')
        ->and(FinanceBillQrisResource::canCreate())->toBeFalse();
});

test('admin cannot upload gif as bill qris', function (): void {
    Storage::fake('s3');
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    $gif = UploadedFile::fake()->createWithContent(
        'qris.gif',
        base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true),
    );

    Livewire::actingAs($admin)
        ->test(ManageFinanceBillQris::class)
        ->callAction('create', data: ['photo_qris' => $gif])
        ->assertHasFormErrors(['photo_qris']);

    expect(FinanceBillQris::query()->where('tenant_id', $this->tenant->id)->exists())->toBeFalse();
});

test('admin can create, replace, and delete bill qris from the crud actions', function (): void {
    Storage::fake('s3');
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    $page = Livewire::actingAs($admin)->test(ManageFinanceBillQris::class)
        ->callAction('create', data: ['photo_qris' => UploadedFile::fake()->image('qris.png')])
        ->assertHasNoFormErrors();

    $qris = FinanceBillQris::query()->where('tenant_id', $this->tenant->id)->firstOrFail();
    expect($qris->photo_qris)->toEndWith('.webp');
    Storage::disk('s3')->assertExists($qris->photo_qris);

    $oldPath = $qris->photo_qris;
    $page->callTableAction('edit', $qris, data: ['photo_qris' => [UploadedFile::fake()->image('qris-updated.png')]])
        ->assertHasNoFormErrors();

    $updatedPath = $qris->fresh()->photo_qris;
    expect($updatedPath)->not->toBe($oldPath);
    Storage::disk('s3')->assertMissing($oldPath);
    Storage::disk('s3')->assertExists($updatedPath);

    $page->callTableAction('delete', $qris->fresh());

    expect(FinanceBillQris::query()->where('tenant_id', $this->tenant->id)->exists())->toBeFalse();
    Storage::disk('s3')->assertMissing($updatedPath);
});

test('deleting bill qris also deletes its s3 image', function (): void {
    Storage::fake('s3');
    $path = 'finance/bill-qris/qris.webp';
    Storage::disk('s3')->put($path, 'image');
    $qris = FinanceBillQris::query()->create([
        'tenant_id' => $this->tenant->id,
        'photo_qris' => $path,
    ]);

    $qris->delete();

    Storage::disk('s3')->assertMissing($path);
});
