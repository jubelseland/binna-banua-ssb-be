<?php

use App\Actions\Training\SaveTrainingPeriod;
use App\Filament\App\Resources\BillingRules\BillingRuleResource;
use App\Filament\App\Resources\CoachAttendances\CoachAttendanceResource;
use App\Filament\App\Resources\Coaches\CoachResource;
use App\Filament\App\Resources\EmployeeAttendances\EmployeeAttendanceResource;
use App\Filament\App\Resources\EmployeeLeaves\EmployeeLeaveResource;
use App\Filament\App\Resources\HealthPartners\HealthPartnerResource;
use App\Filament\App\Resources\HomeBanners\HomeBannerResource;
use App\Filament\App\Resources\Injuries\InjuryResource;
use App\Filament\App\Resources\MarketplaceCategories\MarketplaceCategoryResource;
use App\Filament\App\Resources\MarketplaceOrders\MarketplaceOrderResource;
use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use App\Filament\App\Resources\Notifications\NotificationResource;
use App\Filament\App\Resources\AchievementTypes\AchievementTypeResource;
use App\Filament\App\Pages\ListTeams;
use App\Filament\App\Pages\TenantProfile;
use App\Filament\App\Resources\AgeClasses\AgeClassResource;
use App\Filament\App\Resources\CalendarEvents\CalendarEventResource;
use App\Filament\App\Resources\PromotionRuns\PromotionRunResource;
use App\Filament\App\Resources\StudentFeeOverrides\StudentFeeOverrideResource;
use App\Filament\App\Resources\TenantResource;
use App\Filament\App\Resources\TrainingPeriods\TrainingPeriodResource;
use App\Models\Employee;
use App\Models\EmployeeAttendanceEntry;
use App\Models\EmployeeLeaveRequest;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use ReflectionMethod;

test('personnel and academic resources use the requested labels', function (): void {
    expect(EmployeeAttendanceResource::getNavigationLabel())->toBe('Absensi Pegawai dan Pelatih')
        ->and(EmployeeLeaveResource::getNavigationLabel())->toBe('Izin Pegawai dan Pelatih')
        ->and(TrainingPeriodResource::getNavigationLabel())->toBe('Periode Akademik')
        ->and(TrainingPeriodResource::getNavigationGroup())->toBe('Latihan')
        ->and(TenantProfile::getNavigationGroup())->toBe('Data Master')
        ->and(AgeClassResource::getNavigationGroup())->toBe('Siswa')
        ->and(ListTeams::getNavigationGroup())->toBe('Siswa')
        ->and(CalendarEventResource::getNavigationGroup())->toBe('Latihan')
        ->and(MarketplaceCategoryResource::getNavigationLabel())->toBe('Kategori Produk')
        ->and(MarketplaceProductResource::getNavigationLabel())->toBe('Produk')
        ->and(MarketplaceOrderResource::getNavigationLabel())->toBe('Riwayat Pesanan')
        ->and(HomeBannerResource::getNavigationLabel())->toBe('Banner Beranda')
        ->and(AchievementTypeResource::getNavigationLabel())->toBe('Jenis Prestasi')
        ->and(NotificationResource::shouldRegisterNavigation())->toBeFalse();
});

test('removed resources do not register sidebar navigation', function (): void {
    expect(PromotionRunResource::shouldRegisterNavigation())->toBeFalse()
        ->and(CoachResource::shouldRegisterNavigation())->toBeFalse()
        ->and(CoachAttendanceResource::shouldRegisterNavigation())->toBeFalse()
        ->and(HealthPartnerResource::shouldRegisterNavigation())->toBeFalse()
        ->and(StudentFeeOverrideResource::shouldRegisterNavigation())->toBeFalse()
        ->and(BillingRuleResource::shouldRegisterNavigation())->toBeFalse()
        ->and(InjuryResource::canCreate())->toBeFalse();
});

test('employee role filter limits attendance records to the selected role', function (): void {
    $tenant = Tenant::factory()->create();
    $coachRole = Role::query()->create([
        'tenant_id' => $tenant->id,
        'code' => 'pelatih',
        'name' => 'Pelatih',
        'is_system' => true,
    ]);
    $staffRole = Role::query()->create([
        'tenant_id' => $tenant->id,
        'code' => 'staff',
        'name' => 'Staff',
        'is_system' => false,
    ]);
    $coach = User::factory()->create(['tenant_id' => $tenant->id]);
    $coach->roles()->attach($coachRole);
    $this->actingAs($coach);
    $staff = User::factory()->create(['tenant_id' => $tenant->id]);
    $staff->roles()->attach($staffRole);
    $coachAttendance = EmployeeAttendanceEntry::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => Employee::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $coach->id])->id,
    ]);
    $staffAttendance = EmployeeAttendanceEntry::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => Employee::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $staff->id])->id,
    ]);

    $method = new ReflectionMethod(TenantResource::class, 'employeeRoleFilter');
    $method->setAccessible(true);
    $filter = $method->invoke(null);
    $filteredIds = $filter->apply(EmployeeAttendanceEntry::query(), [
        'value' => $coachRole->id,
        'isActive' => true,
    ])->pluck('id');

    expect($filteredIds)->toContain($coachAttendance->id)
        ->not->toContain($staffAttendance->id);

    $coachLeave = EmployeeLeaveRequest::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => $coachAttendance->employee_id,
    ]);
    $staffLeave = EmployeeLeaveRequest::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => $staffAttendance->employee_id,
    ]);
    $filteredLeaveIds = $filter->apply(EmployeeLeaveRequest::query(), [
        'value' => $coachRole->id,
        'isActive' => true,
    ])->pluck('id');

    expect($filteredLeaveIds)->toContain($coachLeave->id)
        ->not->toContain($staffLeave->id);
});

test('academic periods always span four months', function (): void {
    $tenant = Tenant::factory()->create();
    $adminRole = Role::query()->create([
        'tenant_id' => $tenant->id,
        'code' => 'admin',
        'name' => 'Administrator',
        'is_system' => true,
    ]);
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    $admin->roles()->attach($adminRole);

    $period = app(SaveTrainingPeriod::class)($admin, [
        'name' => 'Akademik 2026 A',
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'reference_year' => 2026,
    ]);

    expect($period->start_date->toDateString())->toBe('2026-01-01')
        ->and($period->end_date->toDateString())->toBe('2026-04-30');
});
