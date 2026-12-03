<?php

use App\Models\AgeClass;
use App\Models\BillType;
use App\Models\Employee;
use App\Models\FinanceBill;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use App\Models\Squad;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MarketplaceOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('backfills missing generated identifiers and keeps them after later runs', function (): void {
    $tenant = Tenant::factory()->create(['name' => 'Bina Banua']);
    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'username' => 'old_username',
    ]);
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
        'name' => 'Budi Santoso',
    ]);
    $employee = Employee::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_number' => null,
    ]);
    $ageClass = AgeClass::query()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Usia 12',
        'age' => 12,
        'is_active' => true,
    ]);
    $squad = Squad::query()->create([
        'tenant_id' => $tenant->id,
        'age_class_id' => $ageClass->id,
        'name' => 'Tim Utama',
        'is_active' => true,
    ]);
    $billType = BillType::query()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Iuran Bulanan',
        'default_amount' => 100000,
        'billing_cycle' => 'four_monthly',
        'is_active' => true,
    ]);
    $category = MarketplaceCategory::factory()->create(['tenant_id' => $tenant->id]);
    $product = MarketplaceProduct::factory()->create([
        'tenant_id' => $tenant->id,
        'marketplace_category_id' => $category->id,
        'name' => 'Training Jersey',
        'sku' => null,
    ]);
    $variant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $tenant->id,
        'marketplace_product_id' => $product->id,
        'sku' => null,
    ]);
    $order = MarketplaceOrder::factory()->create([
        'tenant_id' => $tenant->id,
        'buyer_user_id' => $user->id,
    ]);
    $bill = FinanceBill::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $billType->id,
        'issued_at' => '2026-11-10 10:00:00',
    ]);

    DB::table('students')->where('id', $student->id)->update(['student_code' => '']);
    DB::table('users')->where('id', $user->id)->update(['username' => '']);
    DB::table('employees')->where('id', $employee->id)->update(['employee_number' => '']);
    DB::table('age_classes')->where('id', $ageClass->id)->update(['code' => '']);
    DB::table('squads')->where('id', $squad->id)->update(['code' => '']);
    DB::table('bill_types')->where('id', $billType->id)->update(['code' => '']);
    DB::table('marketplace_products')->where('id', $product->id)->update(['sku' => null]);
    DB::table('marketplace_product_variants')->where('id', $variant->id)->update(['sku' => null]);
    DB::table('marketplace_orders')->where('id', $order->id)->update(['order_number' => '']);
    DB::table('finance_bills')->where('id', $bill->id)->update(['invoice_number' => '']);

    $migration = require database_path('migrations/2026_10_08_114541_backfill_missing_generated_identifier_codes.php');
    $migration->up();

    $student->refresh();
    $user->refresh();
    $employee->refresh();
    $ageClass->refresh();
    $squad->refresh();
    $billType->refresh();
    $product->refresh();
    $variant->refresh();
    $order->refresh();
    $bill->refresh();

    expect($student->student_code)->toMatch('/^66\d{4}$/')
        ->and($user->username)->toMatch('/^budi_santoso66\d{3}$/')
        ->and($employee->employee_number)->toMatch('/^official_66\d{4}$/')
        ->and($ageClass->code)->toMatch('/^usia_12_66\d{4}$/')
        ->and($squad->code)->toMatch('/^tim_utama_66\d{4}$/')
        ->and($billType->code)->toMatch('/^iuran_bulanan_66\d{4}$/')
        ->and($product->sku)->toMatch('/^SKU-TRAINING-JERSEY-66\d{6}$/')
        ->and($variant->sku)->toMatch('/^SKU-TRAINING-JERSEY-66\d{6}$/')
        ->and($order->order_number)->toMatch(MarketplaceOrderService::ORDER_NUMBER_PATTERN)
        ->and($bill->invoice_number)->toBe('INV/2026/11/001');

    $generatedValues = [
        $student->student_code,
        $user->username,
        $employee->employee_number,
        $ageClass->code,
        $squad->code,
        $billType->code,
        $product->sku,
        $variant->sku,
        $order->order_number,
        $bill->invoice_number,
    ];

    $migration->up();

    expect([
        $student->refresh()->student_code,
        $user->refresh()->username,
        $employee->refresh()->employee_number,
        $ageClass->refresh()->code,
        $squad->refresh()->code,
        $billType->refresh()->code,
        $product->refresh()->sku,
        $variant->refresh()->sku,
        $order->refresh()->order_number,
        $bill->refresh()->invoice_number,
    ])->toBe($generatedValues);
});

test('invoice generation increments sequentially per tenant and month and resets across months or tenants', function (): void {
    $tenantA = Tenant::factory()->create(['name' => 'Tenant A']);
    $tenantB = Tenant::factory()->create(['name' => 'Tenant B']);

    $novemberFirst = FinanceBill::factory()->create([
        'tenant_id' => $tenantA->id,
        'issued_at' => '2026-11-05 09:00:00',
    ]);
    $novemberSecond = FinanceBill::factory()->create([
        'tenant_id' => $tenantA->id,
        'issued_at' => '2026-11-20 09:00:00',
    ]);
    $decemberFirst = FinanceBill::factory()->create([
        'tenant_id' => $tenantA->id,
        'issued_at' => '2026-12-01 09:00:00',
    ]);
    $tenantBNovemberFirst = FinanceBill::factory()->create([
        'tenant_id' => $tenantB->id,
        'issued_at' => '2026-11-10 09:00:00',
    ]);

    expect($novemberFirst->invoice_number)->toBe('INV/2026/11/001')
        ->and($novemberSecond->invoice_number)->toBe('INV/2026/11/002')
        ->and($decemberFirst->invoice_number)->toBe('INV/2026/12/001')
        ->and($tenantBNovemberFirst->invoice_number)->toBe('INV/2026/11/001');
});

test('invoice generation handles sequence numbers beyond three digits and converts legacy invoice numbers via migration', function (): void {
    $tenant = Tenant::factory()->create(['name' => 'Tenant Legacy']);

    $bill999 = FinanceBill::factory()->create([
        'tenant_id' => $tenant->id,
        'issued_at' => '2026-11-01 09:00:00',
        'invoice_number' => 'INV/2026/11/999',
    ]);
    $bill1000 = FinanceBill::factory()->create([
        'tenant_id' => $tenant->id,
        'issued_at' => '2026-11-02 09:00:00',
    ]);

    expect($bill999->invoice_number)->toBe('INV/2026/11/999')
        ->and($bill1000->invoice_number)->toBe('INV/2026/11/1000');

    $legacyBill = FinanceBill::factory()->create([
        'tenant_id' => $tenant->id,
        'issued_at' => '2026-10-15 09:00:00',
        'invoice_number' => 'INV-01A2323C-71E5F23973CE',
    ]);

    $migration = require database_path('migrations/2026_12_03_034238_update_finance_bills_invoice_number_format.php');
    $migration->down();
    $migration->up();

    expect($legacyBill->refresh()->invoice_number)->toBe('INV/2026/10/001')
        ->and($bill999->refresh()->invoice_number)->toBe('INV/2026/11/999')
        ->and($bill1000->refresh()->invoice_number)->toBe('INV/2026/11/1000');
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
