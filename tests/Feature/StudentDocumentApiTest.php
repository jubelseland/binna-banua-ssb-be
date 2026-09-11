<?php

use App\Models\StudentDocument;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->studentUser = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $this->token = $this->studentUser->createToken('student-documents')->plainTextToken;
});

test('student can upload, list, update, view, and download own documents', function (): void {
    Storage::fake('s3');

    $response = $this->withToken($this->token)->post('/api/v1/pwa/student/documents', [
        'document_type' => StudentDocument::TYPE_FAMILY_CARD,
        'file' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.document_type_code', StudentDocument::TYPE_FAMILY_CARD)
        ->assertJsonPath('data.document_type', 'Kartu Keluarga')
        ->assertJsonPath('data.document_type_labels.id', 'Kartu Keluarga')
        ->assertJsonPath('data.document_type_labels.en', 'Family Card')
        ->assertJsonPath('data.original_name', 'kk.pdf')
        ->assertJsonPath('data.file_path', fn (mixed $url): bool => is_string($url) && str_starts_with($url, 'http'));

    $document = $this->studentUser->student->documents()->firstOrFail();
    Storage::disk('s3')->assertExists($document->file_path);

    $this->withToken($this->token)
        ->getJson('/api/v1/pwa/student/documents')
        ->assertOk()
        ->assertJsonPath('data.0.document_type_code', StudentDocument::TYPE_FAMILY_CARD);

    $this->withToken($this->token)
        ->patchJson('/api/v1/pwa/student/documents/' . $document->id, [
            'document_type' => StudentDocument::TYPE_FAMILY_CARD,
        ])
        ->assertOk()
        ->assertJsonPath('data.document_type_code', StudentDocument::TYPE_FAMILY_CARD)
        ->assertJsonPath('data.document_type', 'Kartu Keluarga');

    $oldPath = $document->refresh()->file_path;
    $this->withToken($this->token)
        ->post('/api/v1/pwa/student/documents/' . $document->id, [
            '_method' => 'PATCH',
            'file' => UploadedFile::fake()->create('akta-baru.pdf', 100, 'application/pdf'),
        ])
        ->assertOk()
        ->assertJsonPath('data.original_name', 'akta-baru.pdf');

    $newPath = $document->refresh()->file_path;
    expect($newPath)->not->toBe($oldPath);
    Storage::disk('s3')->assertMissing($oldPath);
    Storage::disk('s3')->assertExists($newPath);

    $this->withToken($this->token)
        ->getJson('/api/v1/pwa/student/documents/' . $document->id)
        ->assertOk()
        ->assertJsonPath('data.document_type_code', StudentDocument::TYPE_FAMILY_CARD);

    $this->withToken($this->token)
        ->get('/api/v1/pwa/student/documents/' . $document->id . '/download')
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename=akta-baru.pdf');
});

test('student documents accept only the two WNI and two WNA document types', function (): void {
    Storage::fake('s3');

    expect(StudentDocument::documentTypeOptions())->toEqual([
        StudentDocument::TYPE_FAMILY_CARD => 'Kartu Keluarga',
        StudentDocument::TYPE_BIRTH_CERTIFICATE => 'Akta Kelahiran',
        StudentDocument::TYPE_PASSPORT => 'Passport',
        StudentDocument::TYPE_FOREIGN_BIRTH_CERTIFICATE => 'Birth Certificate',
    ]);

    $this->withToken($this->token)
        ->post('/api/v1/pwa/student/documents', [
            'document_type' => 'identity',
            'file' => UploadedFile::fake()->create('identity.pdf', 100, 'application/pdf'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('document_type');

    $this->withToken($this->token)
        ->post('/api/v1/pwa/student/documents', [
            'document_type' => StudentDocument::TYPE_PASSPORT,
            'file' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'),
        ])
        ->assertCreated();

    $this->withToken($this->token)
        ->post('/api/v1/pwa/student/documents', [
            'document_type' => StudentDocument::TYPE_PASSPORT,
            'file' => UploadedFile::fake()->create('passport-2.pdf', 100, 'application/pdf'),
        ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'DOCUMENT_TYPE_EXISTS');
});

test('student can get document type options with upload state and document id', function (): void {
    $uploadedDocument = StudentDocument::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $this->studentUser->student->id,
        'document_type' => StudentDocument::TYPE_PASSPORT,
    ]);

    $this->withToken($this->token)
        ->getJson('/api/v1/pwa/student/documents/types')
        ->assertOk()
        ->assertJsonPath('data.0.document_type_code', StudentDocument::TYPE_FAMILY_CARD)
        ->assertJsonPath('data.0.is_uploaded', false)
        ->assertJsonPath('data.2.document_type_code', StudentDocument::TYPE_PASSPORT)
        ->assertJsonPath('data.2.document_type', 'Passport')
        ->assertJsonPath('data.2.document_type_labels.en', 'Passport')
        ->assertJsonPath('data.2.is_uploaded', true)
        ->assertJsonPath('data.2.document_id', $uploadedDocument->id);
});

test('student cannot change the document type when updating a document', function (): void {
    $document = StudentDocument::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $this->studentUser->student->id,
        'document_type' => StudentDocument::TYPE_FAMILY_CARD,
    ]);

    $this->withToken($this->token)
        ->patchJson('/api/v1/pwa/student/documents/' . $document->id, [
            'document_type' => StudentDocument::TYPE_BIRTH_CERTIFICATE,
        ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'DOCUMENT_TYPE_IMMUTABLE');
});
