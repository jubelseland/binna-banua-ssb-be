<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\AgeGroup;
use App\Models\CoachProfile;
use App\Models\CoachSquadAssignment;
use App\Models\Employee;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\TrainingScheduleTemplate;
use App\Models\User;
use App\Services\TrainingSessionGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Demo data for MOD-04. There is no CRUD API or Filament resource for training
 * periods, age groups, and squads yet, so this seeder is the supported way to
 * get a working squad structure locally.
 */
class SquadSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', 'ssb-demo')->first();

        if ($tenant === null) {
            $this->command->warn('Tenant ssb-demo tidak ditemukan. Jalankan DatabaseSeeder lebih dulu.');

            return;
        }

        $this->command->warn(PHP_EOL . 'Creating squad structure and memberships...');

        $period = $this->seedTrainingPeriod($tenant);
        $ageGroups = $this->seedAgeGroups($tenant);
        $squads = $this->seedSquads($tenant, $period, $ageGroups);

        $this->seedMemberships($tenant, $ageGroups, $squads);
        $this->seedCoachAssignments($tenant, $squads);
        $this->seedWeeklyTemplates($tenant, $period, $squads);

        $this->command->info('Squad structure and memberships created.');
    }

    private function seedTrainingPeriod(Tenant $tenant): TrainingPeriod
    {
        $year = now()->year;

        return TrainingPeriod::query()->withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => "Periode {$year}"],
            [
                'start_date' => "{$year}-01-01",
                'end_date' => "{$year}-12-31",
                'is_active' => true,
            ],
        );
    }

    /** @return Collection<string, AgeGroup> */
    private function seedAgeGroups(Tenant $tenant): Collection
    {
        $year = now()->year;

        return collect([10, 12, 14])
            ->mapWithKeys(function (int $maxAge) use ($tenant, $year): array {
                $code = "U-{$maxAge}";

                $ageGroup = AgeGroup::query()->withoutGlobalScopes()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'code' => $code],
                    [
                        'name' => "Kelompok Usia {$code}",
                        'min_birth_year' => $year - $maxAge,
                        'max_birth_year' => $year - $maxAge + 1,
                        'is_active' => true,
                    ],
                );

                return [$code => $ageGroup];
            });
    }

    /**
     * @param  Collection<string, AgeGroup>  $ageGroups
     * @return Collection<string, Squad>
     */
    private function seedSquads(Tenant $tenant, TrainingPeriod $period, Collection $ageGroups): Collection
    {
        return $ageGroups->mapWithKeys(function (AgeGroup $ageGroup) use ($tenant, $period): array {
            $squad = Squad::query()->withoutGlobalScopes()->firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'training_period_id' => $period->id,
                    'name' => "{$ageGroup->code} A",
                ],
                [
                    'age_group_id' => $ageGroup->id,
                    'capacity' => 20,
                    'status' => 'active',
                ],
            );

            return [$ageGroup->code => $squad];
        });
    }

    /**
     * Demo students have random birth years, so they are normalised into the
     * seeded age groups to make roster and promotion preview meaningful.
     *
     * @param  Collection<string, AgeGroup>  $ageGroups
     * @param  Collection<string, Squad>  $squads
     */
    private function seedMemberships(Tenant $tenant, Collection $ageGroups, Collection $squads): void
    {
        $codes = $ageGroups->keys()->all();

        Student::query()
            ->withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->orderBy('created_at')
            ->get()
            ->each(function (Student $student, int $index) use ($ageGroups, $squads, $codes): void {
                $code = $codes[$index % count($codes)];
                $ageGroup = $ageGroups[$code];
                $squad = $squads[$code];

                $student->forceFill(['birth_year' => $ageGroup->min_birth_year])->saveQuietly();

                $hasActiveMembership = StudentSquadMembership::query()
                    ->withoutGlobalScopes()
                    ->where('student_id', $student->id)
                    ->active()
                    ->exists();

                if ($hasActiveMembership) {
                    return;
                }

                StudentSquadMembership::query()->withoutGlobalScopes()->create([
                    'tenant_id' => $student->tenant_id,
                    'student_id' => $student->id,
                    'squad_id' => $squad->id,
                    'starts_at' => now()->startOfYear()->toDateString(),
                    'status' => StudentSquadMembership::STATUS_ACTIVE,
                ]);
            });
    }

    /** @param Collection<string, Squad> $squads */
    private function seedCoachAssignments(Tenant $tenant, Collection $squads): void
    {
        $coachProfiles = $this->coachProfilesFor($tenant);

        if ($coachProfiles->isEmpty()) {
            $this->command->warn('Tidak ada akun pelatih untuk ditugaskan ke squad.');

            return;
        }

        $squads->values()->each(function (Squad $squad, int $index) use ($coachProfiles): void {
            $coachProfile = $coachProfiles[$index % $coachProfiles->count()];

            $alreadyAssigned = CoachSquadAssignment::query()
                ->withoutGlobalScopes()
                ->where('squad_id', $squad->id)
                ->where('assignment_type', CoachSquadAssignment::TYPE_HEAD)
                ->active()
                ->exists();

            if ($alreadyAssigned) {
                return;
            }

            CoachSquadAssignment::query()->withoutGlobalScopes()->create([
                'tenant_id' => $squad->tenant_id,
                'squad_id' => $squad->id,
                'coach_profile_id' => $coachProfile->id,
                'assignment_type' => CoachSquadAssignment::TYPE_HEAD,
                'starts_at' => now()->startOfYear()->toDateString(),
            ]);
        });
    }

    /**
     * Coach squad assignments point at coach_profiles, so demo coach accounts
     * get an employee record and coaching profile when they lack one.
     *
     * @return Collection<int, CoachProfile>
     */
    private function coachProfilesFor(Tenant $tenant): Collection
    {
        return User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', UserRole::Pelatih)
            ->orderBy('created_at')
            ->get()
            ->map(function (User $coachUser) use ($tenant): CoachProfile {
                $employee = Employee::query()->withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('user_id', $coachUser->id)
                    ->first()
                    ?? Employee::factory()->create([
                        'tenant_id' => $tenant->id,
                        'user_id' => $coachUser->id,
                        'name' => $coachUser->name,
                        'full_name' => $coachUser->name,
                        'email' => $coachUser->email,
                        'employee_type' => 'coach',
                    ]);

                return CoachProfile::query()->withoutGlobalScopes()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'employee_id' => $employee->id],
                    [
                        'specialization' => 'Teknik dasar',
                        'is_active' => true,
                    ],
                );
            })
            ->values();
    }

    /**
     * @param  Collection<string, Squad>  $squads
     */
    private function seedWeeklyTemplates(Tenant $tenant, TrainingPeriod $period, Collection $squads): void
    {
        $coachProfiles = $this->coachProfilesFor($tenant);

        if ($coachProfiles->isEmpty()) {
            return;
        }

        $squads->values()->each(function (Squad $squad, int $index) use ($tenant, $period, $coachProfiles): void {
            TrainingScheduleTemplate::query()->withoutGlobalScopes()->firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'squad_id' => $squad->id,
                    'day_of_week' => 1,
                ],
                [
                    'training_period_id' => $period->id,
                    'coach_profile_id' => $coachProfiles[$index % $coachProfiles->count()]->id,
                    'start_time' => '16:00:00',
                    'end_time' => '18:00:00',
                    'location' => 'Lapangan Utama',
                    'starts_on' => $period->start_date?->toDateString() ?? now()->startOfYear()->toDateString(),
                    'ends_on' => $period->end_date?->toDateString(),
                    'is_active' => true,
                ],
            );
        });

        app(TrainingSessionGenerator::class)->generateForTenant((string) $tenant->id);
        $this->command->info('Template jadwal Senin 16:00–18:00 dan sesi 14 hari ke depan dibuat.');
    }
}
