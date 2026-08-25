<?php

use App\Filament\App\Widgets\SsbAttendanceChart;
use App\Filament\App\Widgets\SsbOperationsSnapshot;
use App\Filament\App\Widgets\SsbOverviewStats;
use App\Filament\App\Widgets\SsbStudentGrowthChart;
use App\Filament\App\Widgets\SsbStudentStatusChart;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

it('builds dashboard widget data from the current tenant database', function (): void {
    $batch = Batch::factory()->create(['tenant_id' => $this->user->tenant_id, 'name' => 'KU-12 Real']);
    $student = Student::factory()->create([
        'tenant_id' => $this->user->tenant_id,
        'batch_id' => $batch->id,
        'join_date' => now()->toDateString(),
        'status' => 'active',
        'name' => 'Siswa Real',
    ]);
    $schedule = Schedule::factory()->create([
        'batch_id' => $batch->id,
        'coach_id' => null,
        'session_date' => today(),
    ]);
    Attendance::factory()->create([
        'schedule_id' => $schedule->id,
        'student_id' => $student->id,
        'recorded_by' => $this->user->id,
        'status' => 'hadir',
        'recorded_at' => now(),
    ]);

    $stats = invokeWidgetMethod(new SsbOverviewStats, 'getStats');
    expect($stats)->toHaveCount(4)
        ->and($stats[0])->toBeInstanceOf(Stat::class)
        ->and($stats[0]->getValue())->toBe('1')
        ->and($stats[1]->getValue())->toBe('1');

    $attendanceData = invokeWidgetMethod(new SsbAttendanceChart, 'getData');
    expect($attendanceData['datasets'][0]['data'])->toBe([100.0])
        ->and($attendanceData['labels'][0])->toContain('KU-12 Real');

    $statusData = invokeWidgetMethod(new SsbStudentStatusChart, 'getData');
    expect($statusData['labels'])->toBe(['Aktif'])
        ->and($statusData['datasets'][0]['data'])->toBe([1]);

    $growthData = invokeWidgetMethod(new SsbStudentGrowthChart, 'getData');
    expect($growthData['datasets'][0]['data'])->toHaveCount(6)
        ->and($growthData['datasets'][0]['data'][5])->toBe(1);

    $operationsData = invokeWidgetMethod(new SsbOperationsSnapshot, 'getViewData');
    expect($operationsData['schedule'])->toHaveCount(1)
        ->and($operationsData['schedule'][0]['group'])->toBe('KU-12 Real')
        ->and($operationsData['metrics'][0]['value'])->toBe('1')
        ->and($operationsData['activities'])->not->toBeEmpty();
});

it('renders the dashboard without demo labels when no ssb records exist', function (): void {
    Livewire::test(SsbOperationsSnapshot::class)
        ->assertSee('Data aktual database')
        ->assertDontSee('Data demo presentasi')
        ->assertSee('Belum ada jadwal latihan hari ini.');
});

function invokeWidgetMethod(object $widget, string $method): mixed
{
    $reflection = new ReflectionMethod($widget, $method);
    $reflection->setAccessible(true);

    return $reflection->invoke($widget);
}
