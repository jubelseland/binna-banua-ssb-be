<?php

use App\Models\FinanceBill;
use App\Models\FinancePayment;
use App\Models\FinancePaymentAttempt;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $studentUser = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $this->student = $studentUser;
    $this->bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $studentUser->student->id,
        'status' => 'paid',
        'amount_due' => 350000,
    ]);
    $attempt = FinancePaymentAttempt::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $this->bill->id,
        'payment_method_id' => PaymentMethod::query()->where('tenant_id', $this->tenant->id)->where('code', 'transfer')->value('id'),
        'status' => 'paid',
    ]);
    FinancePayment::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $this->bill->id,
        'payment_attempt_id' => $attempt->id,
        'amount_paid' => 350000,
    ]);

    Storage::fake('s3');
    Storage::fake('local');
    Storage::disk('s3')->put(
        'tenants/logos/test.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true),
    );
    $this->tenant->update(['logo_path' => 'tenants/logos/test.png']);
});

test('receipt html embeds the tenant logo instead of relying only on a remote url', function (): void {
    $this->actingAs($this->admin)
        ->get(route('finance-bills.receipt', ['bill' => $this->bill]))
        ->assertOk()
        ->assertSee('data:image/png;base64,', false);
});

test('receipt api exposes the tenant logo url and pdf download format', function (): void {
    $response = $this->withToken($this->student->createToken('receipt-test')->plainTextToken)
        ->getJson('/api/v1/pwa/student/bills/' . $this->bill->id . '/receipt');

    $response
        ->assertOk()
        ->assertJsonPath('data.download_format', 'pdf');

    expect($response->json('data.logo_url'))->toBeString()->not->toBeEmpty();
});

test('student receipt pdf is generated from the browser-rendered html and reused from the cache', function (): void {
    $token = $this->student->createToken('receipt-pdf-test')->plainTextToken;
    $first = $this->withToken($token)
        ->get('/api/v1/pwa/student/bills/' . $this->bill->id . '/receipt/download');

    $second = $this->withToken($token)
        ->get('/api/v1/pwa/student/bills/' . $this->bill->id . '/receipt/download');

    $first
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="kwitansi-' . $this->bill->invoice_number . '.pdf"');

    expect($first->getContent())
        ->toStartWith('%PDF')
        ->toBe($second->getContent());
});
