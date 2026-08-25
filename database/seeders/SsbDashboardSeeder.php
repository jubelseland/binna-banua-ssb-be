<?php

namespace Database\Seeders;

use App\Enums\AgeCategory;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Coach;
use App\Models\ParentStudent;
use App\Models\Schedule;
use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\TournamentResult;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class SsbDashboardSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', 'ssb-demo')->firstOrFail();
        $admin = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', UserRole::Admin)
            ->firstOrFail();

        $this->command->warn(PHP_EOL . 'Creating expanded SSB dashboard data...');

        $coaches = $this->seedCoaches($tenant);
        $batches = $this->seedBatches($tenant, $coaches);
        $students = $this->seedStudents($tenant, $batches);
        $parents = $this->seedParents($tenant);

        $this->seedParentStudentLinks($students, $parents);
        $schedules = $this->seedSchedules($batches, $coaches);
        $this->seedAttendances($schedules, $students, $coaches, $admin);
        $this->seedSkillAssessments($students, $coaches);
        $this->seedViolations($tenant, $students, $coaches, $admin);
        $this->seedTournaments($tenant, $students);

        $this->command->info('Expanded SSB dashboard data created.');
    }

    /** @return Collection<int, Coach> */
    private function seedCoaches(Tenant $tenant): Collection
    {
        $coaches = Coach::query()->where('tenant_id', $tenant->id)->orderBy('id')->get();
        $required = 6 - $coaches->count();

        for ($index = 1; $index <= max(0, $required); $index++) {
            $number = $coaches->count() + $index;
            $coachUser = User::factory()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Pelatih Demo ' . $number,
                'email' => 'pelatih.demo.' . $number . '@ssb-demo.test',
                'password' => Hash::make('Pelatih@12345'),
                'role' => UserRole::Pelatih,
            ]);
            $coaches->push(Coach::factory()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $coachUser->id,
                'name' => $coachUser->name,
                'join_date' => now()->subMonths($number)->toDateString(),
            ]));
        }

        return $coaches->values();
    }

    /** @param Collection<int, Coach> $coaches */
    /** @return Collection<int, Batch> */
    private function seedBatches(Tenant $tenant, Collection $coaches): Collection
    {
        $batches = Batch::query()->where('tenant_id', $tenant->id)->orderBy('id')->get();
        $required = 6 - $batches->count();
        $ageCategories = AgeCategory::cases();

        for ($index = 1; $index <= max(0, $required); $index++) {
            $number = $batches->count() + $index;
            $batches->push(Batch::factory()->create([
                'tenant_id' => $tenant->id,
                'name' => $ageCategories[($number - 1) % count($ageCategories)]->value . ' Demo',
                'age_category' => $ageCategories[($number - 1) % count($ageCategories)],
                'coach_id' => $coaches[($number - 1) % $coaches->count()]->id,
            ]));
        }

        foreach ($batches as $index => $batch) {
            if ($batch->coach_id === null) {
                $batch->update(['coach_id' => $coaches[$index % $coaches->count()]->id]);
            }
        }

        return $batches->values();
    }

    /** @param Collection<int, Batch> $batches */
    /** @return Collection<int, Student> */
    private function seedStudents(Tenant $tenant, Collection $batches): Collection
    {
        $students = Student::query()->where('tenant_id', $tenant->id)->orderBy('id')->get();
        $required = 32 - $students->count();

        for ($index = 1; $index <= max(0, $required); $index++) {
            $number = $students->count() + $index;
            $studentUser = User::factory()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Siswa Demo ' . $number,
                'email' => 'siswa.demo.' . $number . '@ssb-demo.test',
                'password' => Hash::make('Siswa@12345'),
                'role' => UserRole::Siswa,
            ]);
            $status = $number % 11 === 0 ? 'alumni' : ($number % 7 === 0 ? 'inactive' : 'active');

            $students->push(Student::factory()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $studentUser->id,
                'batch_id' => $batches[($number - 1) % $batches->count()]->id,
                'name' => $studentUser->name,
                'join_date' => now()->subMonths($number % 6)->subDays($number)->toDateString(),
                'status' => $status,
            ]));
        }

        return $students->values();
    }

    /** @return Collection<int, User> */
    private function seedParents(Tenant $tenant): Collection
    {
        $parents = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', UserRole::OrangTua)
            ->orderBy('id')
            ->get();
        $required = 16 - $parents->count();

        for ($index = 1; $index <= max(0, $required); $index++) {
            $number = $parents->count() + $index;
            $parents->push(User::factory()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Orang Tua Demo ' . $number,
                'email' => 'orangtua.demo.' . $number . '@ssb-demo.test',
                'password' => Hash::make('OrangTua@12345'),
                'role' => UserRole::OrangTua,
            ]));
        }

        return $parents->values();
    }

    /** @param Collection<int, Student> $students */
    /** @param Collection<int, User> $parents */
    private function seedParentStudentLinks(Collection $students, Collection $parents): void
    {
        foreach ($students as $index => $student) {
            $parent = $parents[$index % $parents->count()];
            $this->createParentLink($parent, $student, $index % 2 === 0, $index % 3 === 0 ? 'ayah' : 'ibu');

            if ($index % 4 === 0) {
                $secondParent = $parents[($index + 1) % $parents->count()];
                $this->createParentLink($secondParent, $student, false, 'wali');
            }
        }
    }

    private function createParentLink(User $parent, Student $student, bool $isPrimary, string $relation): void
    {
        ParentStudent::query()->firstOrCreate(
            [
                'user_id' => $parent->id,
                'student_id' => $student->id,
            ],
            [
                'relation' => $relation,
                'is_primary_contact' => $isPrimary,
            ],
        );
    }

    /** @param Collection<int, Batch> $batches */
    /** @param Collection<int, Coach> $coaches */
    /** @return Collection<int, Schedule> */
    private function seedSchedules(Collection $batches, Collection $coaches): Collection
    {
        $schedules = Schedule::query()
            ->whereHas('batch', fn ($query) => $query->whereIn('id', $batches->pluck('id')))
            ->orderBy('session_date')
            ->get();
        $required = 25 - $schedules->count();

        for ($index = 0; $index < max(0, $required); $index++) {
            $batch = $batches[$index % $batches->count()];
            $sessionDate = $index < 3
                ? today()
                : now()->subDays($index - 1)->toDateString();
            $startTime = $index % 2 === 0 ? '16:00:00' : '17:30:00';
            $endTime = $index % 2 === 0 ? '17:30:00' : '19:00:00';

            $schedules->push(Schedule::factory()->create([
                'batch_id' => $batch->id,
                'coach_id' => $batch->coach_id ?? $coaches[$index % $coaches->count()]->id,
                'session_date' => $sessionDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'location' => 'Lapangan ' . chr(65 + ($index % 3)),
                'created_at' => Carbon::parse($sessionDate)->setTimeFromTimeString($startTime),
            ]));
        }

        return $schedules->values();
    }

    /** @param Collection<int, Schedule> $schedules */
    /** @param Collection<int, Student> $students */
    /** @param Collection<int, Coach> $coaches */
    private function seedAttendances(Collection $schedules, Collection $students, Collection $coaches, User $admin): void
    {
        foreach ($schedules as $scheduleIndex => $schedule) {
            $batchStudents = $students->where('batch_id', $schedule->batch_id)->values();
            $recorderId = $coaches->firstWhere('id', $schedule->coach_id)?->user_id ?? $admin->id;

            foreach ($batchStudents as $studentIndex => $student) {
                $status = match (($scheduleIndex + $studentIndex) % 10) {
                    0 => 'izin',
                    1 => 'sakit',
                    2 => 'alpa',
                    default => 'hadir',
                };
                $recordedAt = Carbon::parse($schedule->session_date)->setTime(19, 0);

                Attendance::query()->firstOrCreate(
                    [
                        'schedule_id' => $schedule->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'status' => $status,
                        'recorded_by' => $recorderId,
                        'recorded_at' => $recordedAt->isFuture() ? now() : $recordedAt,
                    ],
                );
            }
        }
    }

    /** @param Collection<int, Student> $students */
    /** @param Collection<int, Coach> $coaches */
    private function seedSkillAssessments(Collection $students, Collection $coaches): void
    {
        foreach ($students as $index => $student) {
            $coach = $coaches[$index % $coaches->count()];
            $assessmentDate = now()->subDays($index % 90)->toDateString();

            SkillAssessment::query()->firstOrCreate(
                [
                    'tenant_id' => $student->tenant_id,
                    'student_id' => $student->id,
                    'coach_id' => $coach->id,
                    'assessment_date' => $assessmentDate,
                    'category' => ['teknik', 'fisik', 'taktik', 'mental'][$index % 4],
                ],
                [
                    'score' => 60 + (($index * 7) % 36),
                    'notes' => 'Penilaian awal untuk dashboard demo.',
                    'created_at' => now()->subDays($index % 30),
                ],
            );
        }
    }

    /** @param Collection<int, Student> $students */
    /** @param Collection<int, Coach> $coaches */
    private function seedViolations(Tenant $tenant, Collection $students, Collection $coaches, User $admin): void
    {
        $existingCount = Violation::query()->where('tenant_id', $tenant->id)->count();
        $required = 8 - $existingCount;

        for ($index = 0; $index < max(0, $required); $index++) {
            $student = $students[$index % $students->count()];
            $coach = $coaches[$index % $coaches->count()];

            Violation::factory()->create([
                'tenant_id' => $tenant->id,
                'student_id' => $student->id,
                'reported_by' => $coach->user_id ?? $admin->id,
                'category' => ['indisipliner', 'sportivitas', 'kehadiran'][$index % 3],
                'severity' => $index % 4 === 0 ? 'berat' : ($index % 2 === 0 ? 'sedang' : 'ringan'),
                'status' => $index % 3 === 0 ? 'selesai' : 'dalam_proses',
                'incident_date' => now()->subDays($index + 2)->toDateString(),
                'created_at' => now()->subDays($index + 1),
            ]);
        }
    }

    /** @param Collection<int, Student> $students */
    private function seedTournaments(Tenant $tenant, Collection $students): void
    {
        $definitions = [
            ['name' => 'Piala SSB U-10 Demo', 'age_category' => 'U-10', 'status' => 'completed', 'start_date' => now()->subDays(45), 'end_date' => now()->subDays(43)],
            ['name' => 'Liga Pelajar U-12 Demo', 'age_category' => 'U-12', 'status' => 'ongoing', 'start_date' => now()->subDays(3), 'end_date' => now()->addDays(2)],
            ['name' => 'Festival Sepak Bola U-14 Demo', 'age_category' => 'U-14', 'status' => 'upcoming', 'start_date' => now()->addDays(21), 'end_date' => now()->addDays(23)],
        ];

        foreach ($definitions as $definition) {
            $tournament = Tournament::query()->firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'name' => $definition['name'],
                ],
                [
                    ...$definition,
                    'external_source' => 'seed-dashboard',
                    'location' => 'Lapangan Utama SSB',
                    'description' => 'Data demo untuk mengisi dashboard turnamen.',
                ],
            );

            foreach ($students->take(12) as $index => $student) {
                $participant = TournamentParticipant::query()->firstOrCreate(
                    [
                        'tournament_id' => $tournament->id,
                        'student_id' => $student->id,
                    ],
                    ['team_name' => 'SSB Demo ' . $definition['age_category']],
                );

                if ($definition['status'] !== 'upcoming' && $index < 6) {
                    TournamentResult::query()->firstOrCreate(
                        [
                            'tournament_id' => $tournament->id,
                            'student_id' => $participant->student_id,
                            'match_date' => Carbon::parse($definition['start_date'])->addDays($index % 3)->toDateString(),
                            'opponent' => 'SSB Lawan ' . ($index + 1),
                        ],
                        [
                            'result' => ['menang', 'kalah', 'seri'][$index % 3],
                            'ranking' => $index % 3 === 0 ? '8 besar' : null,
                            'notes' => 'Hasil pertandingan demo untuk dashboard.',
                            'created_at' => now()->subDays($index),
                        ],
                    );
                }
            }
        }
    }
}
