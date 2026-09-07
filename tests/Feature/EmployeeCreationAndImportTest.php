<?php

use App\Actions\Employee\CreateEmployeeWithAccount;
use App\Exports\EmployeeImportTemplateExport;
use App\Imports\EmployeeImport;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\EmployeeNumberService;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->actingAs($this->admin);
});

test('creating an employee creates an account and a custom role', function (): void {
    $employee = app(CreateEmployeeWithAccount::class)($this->admin, [
        'full_name' => 'Sari Keuangan',
        'employee_number' => 'EMP-100',
        'role_name' => 'Operator Keuangan',
        'employment_status' => 'active',
        'account_mode' => 'create',
        'account_email' => 'sari@example.com',
        'account_password' => 'password123',
    ]);

    expect($employee->user)->not->toBeNull()
        ->and($employee->user->hasRole('operator_keuangan'))->toBeTrue()
        ->and(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'operator_keuangan')->value('is_system'))->toBeFalse();
});

test('employee numbers are generated per tenant from the highest EMP number', function (): void {
    Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_number' => 'EMP-007',
    ]);
    Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_number' => 'EMP-100',
    ]);

    expect(app(EmployeeNumberService::class)->nextNumber((string) $this->tenant->id))
        ->toBe('EMP-101');

    $employee = app(CreateEmployeeWithAccount::class)($this->admin, [
        'full_name' => 'Nomor Otomatis',
        'role_name' => 'Administrasi',
        'employment_status' => 'active',
        'account_mode' => 'create',
        'account_email' => 'nomor.otomatis@example.com',
        'account_password' => 'password123',
    ]);

    expect($employee->employee_number)->toBe('EMP-101');
});

test('creating an employee with the pelatih role supports coach profiles', function (): void {
    $role = Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'pelatih')->firstOrFail();

    $employee = app(CreateEmployeeWithAccount::class)($this->admin, [
        'full_name' => 'Budi Pelatih',
        'role_id' => $role->id,
        'employment_status' => 'active',
        'account_mode' => 'create',
        'account_email' => 'budi@example.com',
        'account_password' => 'password123',
    ]);

    expect($employee->user->hasRole('pelatih'))->toBeTrue();
});

test('employee creation page is full page and shows account and role setup', function (): void {
    $response = $this->get('/app/employees/create');

    $response->assertOk()
        ->assertSee('Tambah Pegawai')
        ->assertSee('Pilihan akun')
        ->assertSee('Peran Pegawai')
        ->assertSee('Buat akun pengguna baru');
});

test('employee import template and export are downloadable', function (): void {
    $this->get(route('employees.import-template'))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->get(route('employees.export'))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $sheets = (new EmployeeImportTemplateExport)->sheets();

    expect($sheets)->toHaveCount(3)
        ->and($sheets[0]->headings())->toContain('nama_lengkap *', 'peran *', 'email_akun *')
        ->and($sheets[1]->array())->toHaveCount(5);

    $import = new EmployeeImport($this->admin);

    expect($import->sheets())->toHaveCount(1)
        ->and($import->sheets()[0])->not->toBe($import);
});

test('employee import creates a custom role, account, and employee', function (): void {
    $export = new class implements FromArray, WithHeadings
    {
        public function array(): array
        {
            return [[
                'Dewi Import',
                'EMP-200',
                'Admin Operasional',
                '081234567890',
                'Jl. SSB',
                '1990-04-15',
                '2026-09-01',
                'Aktif',
                'dewi.import@example.com',
                'password123',
            ]];
        }

        public function headings(): array
        {
            return (new EmployeeImportTemplateExport)->sheets()[0]->headings();
        }
    };

    $file = UploadedFile::fake()->createWithContent(
        'employees.xlsx',
        Excel::raw($export, ExcelFormat::XLSX),
    );
    $import = new EmployeeImport($this->admin);

    Excel::import($import, $file);

    $employee = Employee::query()->where('tenant_id', $this->tenant->id)->where('full_name', 'Dewi Import')->firstOrFail();

    expect($import->importedRows())->toBe(1)
        ->and($employee->user->hasRole('admin_operasional'))->toBeTrue();
});

test('employee import reports duplicate and required fields with clear messages', function (): void {
    $existingUser = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'email' => 'duplicate.employee@example.com',
    ]);
    Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $existingUser->id,
    ]);

    $export = new class implements FromArray, WithHeadings
    {
        public function array(): array
        {
            return [[
                null,
                'EMP-999',
                null,
                null,
                null,
                null,
                null,
                'Aktif',
                'duplicate.employee@example.com',
                'password123',
            ]];
        }

        public function headings(): array
        {
            return (new EmployeeImportTemplateExport)->sheets()[0]->headings();
        }
    };

    $file = UploadedFile::fake()->createWithContent(
        'invalid-employees.xlsx',
        Excel::raw($export, ExcelFormat::XLSX),
    );

    $exception = null;

    try {
        Excel::import(new EmployeeImport($this->admin), $file);
    } catch (ExcelValidationException $validationException) {
        $exception = $validationException;
    }

    $messages = collect($exception?->failures() ?? [])
        ->flatMap(fn ($failure): array => $failure->errors())
        ->all();

    expect($exception)->toBeInstanceOf(ExcelValidationException::class)
        ->and($messages)->toContain(
            'Nama lengkap employee wajib diisi.',
            'Peran employee wajib diisi.',
            'Email akun employee sudah digunakan.',
        );
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
