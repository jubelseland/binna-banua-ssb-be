<?php

use App\Models\PlayerReport;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlayerReportService;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(
        Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'),
    );
});

test('replacing or clearing a player report deletes the old s3 file', function (): void {
    Storage::fake('s3');
    $oldPath = 'students/reports/old.pdf';
    $newPath = 'students/reports/new.pdf';
    Storage::disk('s3')->put($oldPath, 'old report');
    Storage::disk('s3')->put($newPath, 'new report');
    $report = PlayerReport::factory()->create(['tenant_id' => $this->tenant->id, 'file_path' => $oldPath]);
    $service = app(PlayerReportService::class);

    $service->update($this->admin, $report, ['file_path' => $newPath]);
    Storage::disk('s3')->assertMissing($oldPath);
    Storage::disk('s3')->assertExists($newPath);

});

test('deleting a player report deletes its s3 file', function (): void {
    Storage::fake('s3');
    $path = 'students/reports/report.pdf';
    Storage::disk('s3')->put($path, 'report');
    $report = PlayerReport::factory()->create(['tenant_id' => $this->tenant->id, 'file_path' => $path]);

    $report->delete();

    Storage::disk('s3')->assertMissing($path);
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
