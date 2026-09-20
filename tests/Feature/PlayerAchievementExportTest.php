<?php

use App\Exports\PlayerAchievementExport;
use App\Filament\App\Resources\PlayerAchievements\Pages\ManagePlayerAchievements;
use App\Models\AchievementType;
use App\Models\PlayerAchievement;
use App\Models\Role;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('data prestasi provides an export action', function (): void {
    Livewire::actingAs($this->admin)
        ->test(ManagePlayerAchievements::class);

    $this->get('/app/player-achievements')
        ->assertOk()
        ->assertSee('Export Excel');
});

test('data prestasi export downloads the current tenant achievements', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $achievementType = AchievementType::factory()->create(['tenant_id' => $this->tenant->id]);
    $achievement = PlayerAchievement::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'achievement_type_id' => $achievementType->id,
        'title' => 'Juara Nasional',
    ]);

    Excel::fake();

    $this->get(route('player-achievements.export'))->assertOk();

    Excel::assertDownloaded('data-prestasi.xlsx', function (PlayerAchievementExport $export) use ($achievement): bool {
        $rows = $export->collection();

        return $rows instanceof Collection
            && $rows->count() === 1
            && $rows->first()[4] === $achievement->title;
    });
});
