<?php

use App\Models\Announcement;
use App\Models\Notification;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TranslationService;
use Illuminate\Support\Facades\Http;

test('indonesian form values are stored as id and en JSON', function (): void {
    config(['services.google_translate.key' => null]);
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $announcement = Announcement::query()->create([
        'tenant_id' => $tenant->id,
        'created_by' => $user->id,
        'title_id' => 'Latihan sore',
        'content_id' => 'Latihan dimulai pukul empat.',
        'status' => 'draft',
    ]);

    expect($announcement->title)->toBe(['id' => 'Latihan sore', 'en' => 'Latihan sore'])
        ->and($announcement->content)->toBe(['id' => 'Latihan dimulai pukul empat.', 'en' => 'Latihan dimulai pukul empat.']);
});

test('configured translation provider is used for english values', function (): void {
    config(['services.google_translate.key' => 'test-key']);
    Http::fake([
        'https://translation.googleapis.com/*' => Http::response([
            'data' => ['translations' => [['translatedText' => 'Afternoon training']]],
        ]),
    ]);

    expect(app(TranslationService::class)->translateToEnglish('Latihan sore'))->toBe('Afternoon training');
    Http::assertSent(fn ($request): bool => $request->data()['source'] === 'id' && $request->data()['target'] === 'en');
});

test('notification API data exposes the translated JSON object', function (): void {
    $notification = Notification::factory()->create();

    expect($notification->title)->toHaveKeys(['id', 'en'])
        ->and($notification->message)->toHaveKeys(['id', 'en']);
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
