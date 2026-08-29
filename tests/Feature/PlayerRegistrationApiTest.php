<?php

use App\Models\Batch;
use App\Models\PlayerRegistration;
use App\Models\PlayerRegistrationStatusHistory;
use App\Models\RegistrationDocument;
use App\Models\Student;
use App\Models\StudentActivationToken;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function mod05ActingAsStaff(Tenant $tenant): User
{
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($user, 'admin_staff');
    Sanctum::actingAs($user);

    return $user;
}

function mod05Payload(): array
{
    return [
        'player' => [
            'name' => 'Raka Pratama',
            'birth_year' => 2014,
            'gender' => 'L',
            'address' => 'Jl. Lapangan 1',
        ],
        'guardian' => [
            'name' => 'Budi Pratama',
            'relation' => 'ayah',
            'phone' => '081234567890',
            'email' => 'budi@example.test',
        ],
        'consent' => true,
    ];
}

it('creates a public player registration and protects its status with a token', function (): void {
    Storage::fake('local');
    $tenant = Tenant::factory()->create(['is_public' => true]);

    $response = $this->postJson('/api/v1/public/player-registrations', mod05Payload())
        ->assertCreated()
        ->assertJsonPath('data.status', PlayerRegistration::STATUS_SUBMITTED)
        ->assertJsonPath('data.player.name', 'Raka Pratama');

    $number = $response->json('data.registration_number');
    $token = $response->json('data.status_token');

    expect($number)->toMatch('/^PPDB-\d{4}-\d{6}$/')
        ->and($token)->toBeString()->toHaveLength(64)
        ->and(PlayerRegistration::first()->tenant_id)->toBe($tenant->id)
        ->and(PlayerRegistrationStatusHistory::first()->to_status)->toBe(PlayerRegistration::STATUS_SUBMITTED);

    $this->getJson("/api/v1/public/player-registrations/{$number}/status")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status_token');

    $this->withHeader('X-Registration-Token', $token)
        ->getJson("/api/v1/public/player-registrations/{$number}/status")
        ->assertSuccessful()
        ->assertJsonPath('data.registration_number', $number);
});

it('uploads and verifies a private registration document', function (): void {
    Storage::fake('local');
    Tenant::factory()->create(['is_public' => true]);
    $response = $this->postJson('/api/v1/public/player-registrations', mod05Payload());
    $number = $response->json('data.registration_number');
    $token = $response->json('data.status_token');

    $upload = $this->withHeader('X-Registration-Token', $token)
        ->post("/api/v1/public/player-registrations/{$number}/documents", [
            'document_type' => 'birth_certificate',
            'document' => UploadedFile::fake()->create('akta-kelahiran.pdf', 200, 'application/pdf'),
        ])
        ->assertCreated();

    $documentId = $upload->json('data.id');
    $document = RegistrationDocument::findOrFail($documentId);
    Storage::disk('local')->assertExists($document->path);

    $admin = mod05ActingAsStaff($document->registration->tenant);
    $this->patchJson("/api/v1/admin/player-registrations/{$document->player_registration_id}/documents/{$document->id}", [
        'verification_status' => 'verified',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.verification_status', 'verified');

    expect($admin->hasPermission('staff.registration.document.verify'))->toBeTrue();
});

it('rejects invalid document files and supports revision requests', function (): void {
    Storage::fake('local');
    Tenant::factory()->create(['is_public' => true]);
    $response = $this->postJson('/api/v1/public/player-registrations', mod05Payload());
    $number = $response->json('data.registration_number');
    $token = $response->json('data.status_token');

    $this->withHeader('X-Registration-Token', $token)
        ->post("/api/v1/public/player-registrations/{$number}/documents", [
            'document_type' => 'birth_certificate',
            'document' => UploadedFile::fake()->create('script.exe', 200, 'application/octet-stream'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('document');

    $registration = PlayerRegistration::firstOrFail();
    $admin = mod05ActingAsStaff($registration->tenant);

    $this->patchJson("/api/v1/admin/player-registrations/{$registration->id}/status", [
        'status' => PlayerRegistration::STATUS_REVISION_REQUESTED,
        'note' => 'Mohon unggah dokumen yang lebih jelas.',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', PlayerRegistration::STATUS_REVISION_REQUESTED);

    expect($admin->hasPermission('staff.registration.review'))->toBeTrue();
});

it('approves and converts a registration into a student account with activation token', function (): void {
    Tenant::factory()->create(['is_public' => true]);
    $response = $this->postJson('/api/v1/public/player-registrations', mod05Payload());
    $registrationId = $response->json('data.id');
    $admin = mod05ActingAsStaff(Tenant::findOrFail(PlayerRegistration::findOrFail($registrationId)->tenant_id));
    $batch = Batch::factory()->create(['tenant_id' => $admin->tenant_id]);

    $this->patchJson("/api/v1/admin/player-registrations/{$registrationId}/status", [
        'status' => PlayerRegistration::STATUS_ACCEPTED,
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', PlayerRegistration::STATUS_ACCEPTED);

    $conversion = $this->postJson("/api/v1/admin/player-registrations/{$registrationId}/convert", [
        'batch_id' => $batch->id,
    ])
        ->assertCreated()
        ->assertJsonPath('data.registration.status', PlayerRegistration::STATUS_CONVERTED)
        ->assertJsonPath('data.student.name', 'Raka Pratama');

    expect($conversion->json('data.activation_token'))->toBeString()->toHaveLength(64)
        ->and(Student::where('tenant_id', $admin->tenant_id)->count())->toBe(1)
        ->and(StudentActivationToken::count())->toBe(1)
        ->and(User::where('role', 'siswa')->where('tenant_id', $admin->tenant_id)->count())->toBe(1);
});

it('keeps admin registration queries isolated by tenant', function (): void {
    $first = Tenant::factory()->create(['is_public' => true]);
    $second = Tenant::factory()->create(['is_public' => true]);
    $registration = PlayerRegistration::factory()->create(['tenant_id' => $second->id]);
    mod05ActingAsStaff($first);

    $this->getJson('/api/v1/admin/player-registrations')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 0);

    $this->getJson("/api/v1/admin/player-registrations/{$registration->id}")
        ->assertNotFound()
        ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');
});
