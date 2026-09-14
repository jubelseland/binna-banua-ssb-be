<?php

use App\Livewire\SsbDatabaseNotifications;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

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

test('web notification bell reads app notifications and opens a detail with a module link', function (): void {
    $user = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $announcement = Announcement::factory()->create(['tenant_id' => $this->tenant->id]);
    $linkedNotification = Notification::factory()->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $user->id,
        'type' => 'announcement',
        'data' => ['status' => 'published'],
        'source_type' => Announcement::class,
        'source_id' => $announcement->id,
    ]);
    $detailNotification = Notification::factory()->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $user->id,
        'type' => 'custom_message',
    ]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    $component = Livewire::actingAs($user)->test(SsbDatabaseNotifications::class);

    expect($component->instance()->getUnreadNotificationsCount())->toBe(2)
        ->and($component->instance()->getNotificationUrl($linkedNotification))
        ->toContain('/app/announcements/' . $announcement->id)
        ->and($component->instance()->getNotificationDetails($linkedNotification))
        ->toMatchArray([
            'module' => 'Pengumuman',
            'event' => 'Pengumuman diterbitkan',
            'status' => 'Diterbitkan',
        ]);

    $component->call('openNotification', $linkedNotification->id)
        ->assertSet('selectedNotificationId', (string) $linkedNotification->id)
        ->assertSee('Detail notifikasi')
        ->assertSee('Pengumuman')
        ->assertSee('Diterbitkan')
        ->assertSee('Buka data terkait');

    expect($linkedNotification->refresh()->read_at)->not->toBeNull();

    Livewire::actingAs($user)
        ->test(SsbDatabaseNotifications::class)
        ->call('openNotification', $detailNotification->id)
        ->assertSet('selectedNotificationId', (string) $detailNotification->id);
});

test('web notification inbox keeps read notifications and paginates older records', function (): void {
    $user = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $readNotification = Notification::factory()->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $user->id,
        'read_at' => now()->subMinute(),
        'created_at' => now(),
    ]);
    Notification::factory()->count(20)->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $user->id,
        'created_at' => now()->subMinutes(5),
    ]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    $component = Livewire::actingAs($user)->test(SsbDatabaseNotifications::class);
    $notifications = $component->instance()->getNotifications();

    expect($notifications->perPage())->toBe(20)
        ->and($notifications->hasPages())->toBeTrue()
        ->and($notifications->getCollection()->pluck('id'))->toContain($readNotification->id)
        ->and($component->instance()->getUnreadNotificationsCount())->toBe(20);
});

test('web notification actions keep read rows and stay scoped to the acting user', function (): void {
    $user = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $otherUser = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $userNotification = Notification::factory()->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $user->id,
    ]);
    $otherUserNotification = Notification::factory()->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $otherUser->id,
    ]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    $component = Livewire::actingAs($user)->test(SsbDatabaseNotifications::class);

    $component->call('markNotificationAsRead', $userNotification->id);

    expect($userNotification->refresh()->read_at)->not->toBeNull()
        ->and($component->instance()->getNotificationsQuery()->whereKey($userNotification->id)->exists())->toBeTrue();

    $component->call('removeNotification', $otherUserNotification->id);

    expect(Notification::query()->whereKey($otherUserNotification->id)->exists())->toBeTrue();

    $component->call('removeNotification', $userNotification->id);

    expect(Notification::query()->whereKey($userNotification->id)->exists())->toBeFalse();
});
