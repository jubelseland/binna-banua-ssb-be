<?php

use App\Actions\Training\SaveTrainingPeriod;
use App\Exceptions\ApiException;
use App\Filament\App\Pages\ListTeams;
use App\Filament\App\Pages\TenantProfile;
use App\Filament\App\Resources\AchievementTypes\AchievementTypeResource;
use App\Filament\App\Resources\AgeClasses\AgeClassResource;
use App\Filament\App\Resources\BillingRules\BillingRuleResource;
use App\Filament\App\Resources\BillTypes\BillTypeResource;
use App\Filament\App\Resources\CalendarEvents\CalendarEventResource;
use App\Filament\App\Resources\CoachAttendances\CoachAttendanceResource;
use App\Filament\App\Resources\Coaches\CoachResource;
use App\Filament\App\Resources\EmployeeAttendances\EmployeeAttendanceResource;
use App\Filament\App\Resources\EmployeeLeaves\EmployeeLeaveResource;
use App\Filament\App\Resources\FinanceBills\FinanceBillResource;
use App\Filament\App\Resources\HealthPartners\HealthPartnerResource;
use App\Filament\App\Resources\HomeBanners\HomeBannerResource;
use App\Filament\App\Resources\Injuries\InjuryResource;
use App\Filament\App\Resources\MarketplaceCategories\MarketplaceCategoryResource;
use App\Filament\App\Resources\MarketplaceOrders\MarketplaceOrderResource;
use App\Filament\App\Resources\MarketplaceOrders\RelationManagers\MarketplaceOrderItemsRelationManager;
use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use App\Filament\App\Resources\MarketplaceProducts\RelationManagers\MarketplaceProductVariantsRelationManager;
use App\Filament\App\Resources\Notifications\NotificationResource;
use App\Filament\App\Resources\PlayerReports\PlayerReportResource;
use App\Filament\App\Resources\PromotionRuns\PromotionRunResource;
use App\Filament\App\Resources\Schedules\ScheduleResource;
use App\Filament\App\Resources\StudentFeeOverrides\StudentFeeOverrideResource;
use App\Filament\App\Resources\Students\StudentResource;
use App\Filament\App\Resources\TenantResource;
use App\Filament\App\Resources\TournamentMatches\TournamentMatchResource;
use App\Filament\App\Resources\Tournaments\TournamentResource;
use App\Filament\App\Resources\TournamentTeams\TournamentTeamResource;
use App\Filament\App\Resources\TrainingPeriods\TrainingPeriodResource;
use App\Filament\App\Resources\TrainingSessions\TrainingSessionResource;
use App\Models\Employee;
use App\Models\EmployeeAttendanceEntry;
use App\Models\EmployeeLeaveRequest;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\TrainingSession;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;

test('personnel and academic resources use the requested labels', function (): void {
    expect(EmployeeAttendanceResource::getNavigationLabel())->toBe('Absensi Pegawai dan Pelatih')
        ->and(EmployeeLeaveResource::getNavigationLabel())->toBe('Izin Pegawai dan Pelatih')
        ->and(TrainingPeriodResource::getNavigationLabel())->toBe('Periode Akademik')
        ->and(TrainingPeriodResource::getNavigationGroup())->toBe('Latihan')
        ->and(TenantProfile::getNavigationGroup())->toBe('Data Master')
        ->and(AgeClassResource::getNavigationGroup())->toBe('Siswa')
        ->and(ListTeams::getNavigationGroup())->toBe('Siswa')
        ->and(StudentResource::getNavigationGroup())->toBe('Siswa')
        ->and(StudentResource::getNavigationLabel())->toBe('Data Siswa')
        ->and(CalendarEventResource::getNavigationGroup())->toBe('Latihan')
        ->and(MarketplaceCategoryResource::getNavigationLabel())->toBe('Kategori Produk')
        ->and(MarketplaceProductResource::getNavigationLabel())->toBe('Produk')
        ->and(MarketplaceOrderResource::getNavigationLabel())->toBe('Riwayat Pesanan')
        ->and(HomeBannerResource::getNavigationLabel())->toBe('Banner Beranda')
        ->and(AchievementTypeResource::getNavigationLabel())->toBe('Jenis Prestasi')
        ->and(NotificationResource::shouldRegisterNavigation())->toBeFalse()
        ->and(TournamentResource::shouldRegisterNavigation())->toBeFalse()
        ->and(TournamentMatchResource::shouldRegisterNavigation())->toBeFalse()
        ->and(TournamentTeamResource::shouldRegisterNavigation())->toBeFalse()
        ->and(TournamentResource::isDiscovered())->toBeFalse()
        ->and(TournamentMatchResource::isDiscovered())->toBeFalse()
        ->and(TournamentTeamResource::isDiscovered())->toBeFalse();
});

test('achievement, report, and billing forms expose only the required fields', function (): void {
    $componentNames = static fn (array $components): array => array_map(
        static fn (object $component): string => $component->getName(),
        $components,
    );

    expect(array_intersect(['name', 'is_active'], $componentNames(AchievementTypeResource::formComponents())))->toHaveCount(2)
        ->and(array_intersect(['average_score'], $componentNames(PlayerReportResource::formComponents())))->toBe([])
        ->and(array_intersect(['period_key'], $componentNames(FinanceBillResource::createFormComponents())))->toBe([])
        ->and(array_intersect(['name', 'code', 'default_amount', 'billing_cycle'], $componentNames(BillTypeResource::formComponents())))->toHaveCount(4);
});

test('marketplace and banner forms expose user-friendly fields', function (): void {
    $componentNames = static fn (array $components): array => array_map(
        static fn (object $component): string => $component->getName(),
        $components,
    );

    expect(array_intersect(['name_id', 'sort_order', 'is_active'], $componentNames(MarketplaceCategoryResource::formComponents())))->toHaveCount(3)
        ->and(array_intersect(['marketplace_category_id', 'name_id', 'description_id', 'image_path', 'is_active', 'variants'], $componentNames(MarketplaceProductResource::formComponents())))->toHaveCount(6)
        ->and(array_intersect(['image_path', 'sort_order', 'is_active'], $componentNames(HomeBannerResource::formComponents())))->toHaveCount(3);
});

test('marketplace product form manages variants and stores product images on s3', function (): void {
    $components = MarketplaceProductResource::formComponents();
    $image = collect($components)->first(fn (object $component): bool => $component->getName() === 'image_path');
    $variants = collect($components)->first(fn (object $component): bool => $component->getName() === 'variants');

    expect($image)
        ->toBeInstanceOf(FileUpload::class)
        ->and($image->getDiskName())->toBe('s3')
        ->and($image->getVisibility())->toBe('public')
        ->and($variants)
        ->toBeInstanceOf(Repeater::class)
        ->and($variants->getRelationshipName())->toBe('variants')
        ->and(array_map(
            static fn (object $component): string => $component->getName(),
            MarketplaceProductResource::variantFormComponents(),
        ))
        ->toEqual(['name', 'sku', 'image_path', 'size_selection', 'sizes', 'is_active']);
});

test('marketplace web exposes product variants and order item details', function (): void {
    expect(MarketplaceProductResource::getRelations())
        ->toContain(MarketplaceProductVariantsRelationManager::class)
        ->and(MarketplaceOrderResource::getRelations())
        ->toContain(MarketplaceOrderItemsRelationManager::class)
        ->and(array_keys(MarketplaceOrderResource::getPages()))
        ->toContain('view');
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
    ]);

    expect($period->start_date->toDateString())->toBe('2026-01-01')
        ->and($period->end_date->toDateString())->toBe('2026-04-30')
        ->and($period->getAttributes())->not->toHaveKey('reference_year');
});

test('period action errors are converted into safe notifications', function (): void {
    expect(fn (): mixed => TrainingPeriodResource::runPeriodAction(
        fn (): never => throw new ApiException('TRAINING_PERIOD_OVERLAP', 'Periode akademik bertabrakan', 422),
        'Tidak boleh muncul',
    ))->not->toThrow(Throwable::class);
});

test('academic period validation rejects invalid values before saving', function (): void {
    $tenant = Tenant::factory()->create();
    $adminRole = Role::query()->create([
        'tenant_id' => $tenant->id,
        'code' => 'admin',
        'name' => 'Administrator',
        'is_system' => true,
    ]);
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    $admin->roles()->attach($adminRole);
    $savePeriod = app(SaveTrainingPeriod::class);

    expect(fn (): mixed => $savePeriod($admin, [
        'name' => '',
        'start_date' => '2026-01-01',
    ]))->toThrow(ApiException::class, 'Nama periode akademik wajib diisi')
        ->and(fn (): mixed => $savePeriod($admin, [
            'name' => 'Periode tidak valid',
            'start_date' => 'not-a-date',
        ]))->toThrow(ApiException::class, 'Tanggal mulai periode tidak valid')
        ->and(fn (): mixed => $savePeriod($admin, [
            'name' => 'Periode status tidak valid',
            'start_date' => '2026-01-01',
            'is_active' => 'maybe',
        ]))->toThrow(ApiException::class, 'Status aktif periode tidak valid');
});

test('schedule and session forms use team and academic period ownership', function (): void {
    $componentNames = static fn (array $components): array => array_map(
        static fn (object $component): string => $component->getName(),
        $components,
    );

    $scheduleNames = $componentNames(ScheduleResource::scheduleFormComponents());
    $sessionNames = $componentNames(TrainingSessionResource::createFormComponents());
    $schedulePeriod = collect(ScheduleResource::scheduleFormComponents())->first(fn (object $component): bool => $component->getName() === 'training_period_id');
    $sessionPeriod = collect(TrainingSessionResource::createFormComponents())->first(fn (object $component): bool => $component->getName() === 'training_period_id');

    expect(array_intersect(['training_period_id', 'squad_id', 'day_of_week'], $scheduleNames))->toHaveCount(3)
        ->and(array_intersect(['tournament_team_id', 'coach_profile_id', 'starts_on', 'ends_on'], $scheduleNames))->toBe([])
        ->and(array_intersect(['training_period_id', 'squad_id'], $sessionNames))->toHaveCount(2)
        ->and(array_intersect(['tournament_team_id', 'coach_profile_id'], $sessionNames))->toBe([])
        ->and($schedulePeriod)->toBeInstanceOf(Hidden::class)
        ->and($sessionPeriod)->toBeInstanceOf(Hidden::class);
});

test('manajemen jadwal only lists sessions from the active period', function (): void {
    $this->seed();
    $tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $tenant->id)->where('code', 'admin')->value('id'));
    $this->actingAs($admin);

    $activePeriod = TrainingPeriod::factory()->active()->create(['tenant_id' => $tenant->id]);
    $oldPeriod = TrainingPeriod::factory()->create(['tenant_id' => $tenant->id]);
    $squad = Squad::factory()->create(['tenant_id' => $tenant->id]);
    $activeSession = TrainingSession::factory()->create([
        'tenant_id' => $tenant->id,
        'training_period_id' => $activePeriod->id,
        'squad_id' => $squad->id,
    ]);
    $oldSession = TrainingSession::factory()->create([
        'tenant_id' => $tenant->id,
        'training_period_id' => $oldPeriod->id,
        'squad_id' => $squad->id,
    ]);

    expect(TrainingSessionResource::getEloquentQuery()->pluck('id')->all())
        ->toBe([$activeSession->id])
        ->and(TrainingSessionResource::activePeriodLabel())->toContain($activePeriod->name)
        ->and(TrainingSessionResource::activePeriodLabel())->not->toContain($oldPeriod->name);
});
