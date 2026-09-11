<?php

use App\Models\Notification;
use App\Models\Tenant;
use App\Models\User;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
});

test('notification list exposes status and supports status filtering', function (): void {
    $tenant = $this->tenant;
    $user = User::factory()->asStudent()->create(['tenant_id' => $tenant->id]);
    $token = $user->createToken('notification-api')->plainTextToken;
    $notification = Notification::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
    ]);

    $this->withToken($token)
        ->getJson('/api/v1/pwa/notifications?status=unread')
        ->assertOk()
        ->assertJsonPath('data.0.id', (string) $notification->id)
        ->assertJsonPath('data.0.status', Notification::STATUS_UNREAD)
        ->assertJsonPath('meta.total', 1);

    $notification->update(['read_at' => now()]);

    $this->withToken($token)
        ->getJson('/api/v1/pwa/notifications?status=read')
        ->assertOk()
        ->assertJsonPath('data.0.status', Notification::STATUS_READ)
        ->assertJsonPath('meta.total', 1);
});

test('notification API can delete one notification and all notifications', function (): void {
    $tenant = $this->tenant;
    $user = User::factory()->asStudent()->create(['tenant_id' => $tenant->id]);
    $token = $user->createToken('notification-delete-api')->plainTextToken;
    $notification = Notification::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
    ]);

    $this->withToken($token)
        ->deleteJson('/api/v1/pwa/notifications/' . $notification->id)
        ->assertOk();

    expect(Notification::query()->whereKey($notification->id)->exists())->toBeFalse();

    Notification::factory()->count(2)->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
    ]);

    $this->withToken($token)
        ->deleteJson('/api/v1/pwa/notifications')
        ->assertOk()
        ->assertJsonPath('data.deleted_count', 2);

    expect(Notification::query()->where('tenant_id', $tenant->id)->where('user_id', $user->id)->count())->toBe(0);
});
