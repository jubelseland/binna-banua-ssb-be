<?php

use App\Filament\App\Resources\FinancePaymentAttempts\Pages\ManageFinancePaymentAttempts;
use App\Models\FinanceBill;
use App\Models\FinancePaymentAttempt;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->studentUser = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $this->bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $this->studentUser->student->id,
        'amount_due' => 250000,
    ]);
    $this->qris = PaymentMethod::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'qris')
        ->firstOrFail();
});

test('student payment attempt stores a required proof image as private webp in s3', function (): void {
    Storage::fake('s3');
    $image = UploadedFile::fake()->image('payment-proof.png', 120, 120);

    $this->withToken($this->studentUser->createToken('payment-proof')->plainTextToken)
        ->post('/api/v1/pwa/student/bills/' . $this->bill->id . '/payment-attempts', [
            'amount' => 250000,
            'payment_method_id' => $this->qris->id,
            'proof_image' => $image,
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.status_code', 'pending');

    $attempt = FinancePaymentAttempt::query()->firstOrFail();
    $path = $attempt->proof_image_path;
    $contents = Storage::disk('s3')->get($path);

    expect($path)
        ->toStartWith('finance/payment-proofs/')
        ->toEndWith('.webp')
        ->and($contents)
        ->toStartWith('RIFF')
        ->and(substr($contents, 8, 4))->toBe('WEBP');
});

test('student payment attempt rejects a missing proof image', function (): void {
    $this->withToken($this->studentUser->createToken('missing-payment-proof')->plainTextToken)
        ->post('/api/v1/pwa/student/bills/' . $this->bill->id . '/payment-attempts', [
            'amount' => 250000,
            'payment_method_id' => $this->qris->id,
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('proof_image');

    expect(FinancePaymentAttempt::query()->exists())->toBeFalse();
});

test('student payment attempt rejects a non-image proof', function (): void {
    Storage::fake('s3');

    $this->withToken($this->studentUser->createToken('invalid-payment-proof')->plainTextToken)
        ->post('/api/v1/pwa/student/bills/' . $this->bill->id . '/payment-attempts', [
            'amount' => 250000,
            'payment_method_id' => $this->qris->id,
            'proof_image' => UploadedFile::fake()->create('proof.pdf', 20, 'application/pdf'),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('proof_image');

    expect(FinancePaymentAttempt::query()->exists())->toBeFalse();
});

test('student payment attempt rejects gif proof images', function (): void {
    Storage::fake('s3');

    $gifContents = base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==', true);

    $this->withToken($this->studentUser->createToken('gif-payment-proof')->plainTextToken)
        ->post('/api/v1/pwa/student/bills/' . $this->bill->id . '/payment-attempts', [
            'amount' => 250000,
            'payment_method_id' => $this->qris->id,
            'proof_image' => UploadedFile::fake()->createWithContent('proof.gif', $gifContents),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('proof_image');

    expect(FinancePaymentAttempt::query()->exists())->toBeFalse();
});

test('student can submit a new proof after an admin rejects a payment attempt', function (): void {
    Storage::fake('s3');
    $attempt = FinancePaymentAttempt::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $this->bill->id,
        'payment_method_id' => $this->qris->id,
        'status' => 'pending',
    ]);
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    Livewire::actingAs($admin)
        ->test(ManageFinancePaymentAttempts::class)
        ->callAction(TestAction::make('reject')->table($attempt), data: [
            'rejection_reason' => 'Bukti tidak terbaca.',
        ])
        ->assertHasNoActionErrors();

    $studentToken = $this->studentUser->createToken('resubmit-payment-proof')->plainTextToken;

    $this->withToken($studentToken)
        ->post('/api/v1/pwa/student/bills/' . $this->bill->id . '/payment-attempts', [
            'amount' => 250000,
            'payment_method_id' => $this->qris->id,
            'proof_image' => UploadedFile::fake()->image('new-payment-proof.png', 120, 120),
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.status_code', 'pending');

    $this->withToken($studentToken)
        ->getJson('/api/v1/pwa/student/bills/' . $this->bill->id)
        ->assertSuccessful()
        ->assertJsonFragment([
            'status_code' => 'rejected',
            'rejection_reason' => 'Bukti tidak terbaca.',
        ]);

    expect(FinancePaymentAttempt::query()->where('finance_bill_id', $this->bill->id)->count())->toBe(2)
        ->and($attempt->fresh()->status)->toBe('rejected')
        ->and(FinancePaymentAttempt::query()->where('finance_bill_id', $this->bill->id)->where('status', 'pending')->exists())->toBeTrue();
});

test('admin can open an uploaded payment proof from the verification table icon', function (): void {
    Storage::fake('s3');
    $path = 'finance/payment-proofs/payment-proof.webp';
    Storage::disk('s3')->put($path, 'webp-image', ['visibility' => 'private']);
    $attempt = FinancePaymentAttempt::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $this->bill->id,
        'payment_method_id' => $this->qris->id,
        'proof_image_path' => $path,
    ]);
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    Livewire::actingAs($admin)
        ->test(ManageFinancePaymentAttempts::class)
        ->assertCanSeeTableRecords([$attempt])
        ->assertTableActionVisible('paymentProof', $attempt)
        ->assertTableActionShouldOpenUrlInNewTab('paymentProof', $attempt);
});
