<?php

use App\Models\MarketplaceOrder;
use App\Models\PlatformUser;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
});

test('admin can open canonical tenant web resource routes', function (): void {
    $routes = [
        'users',
        'roles',
        'employees',
        'coaches',
        'age-classes',
        'squads',
        'list-teams',
        'training-periods',
        'schedules',
        'training-sessions',
        'calendar-events',
        'student-attendances',
        'student-leaves',
        'player-reports',
        'player-achievements',
        'tournaments',
        'tournament-matches',
        'injuries',
        'health-partners',
        'injury-referrals',
        'bill-types',
        'billing-rules',
        'student-fee-overrides',
        'finance-bills',
        'scholarships',
        'finance-payments',
        'marketplace-categories',
        'marketplace-products',
        'marketplace-orders',
        'announcements',
        'notifications',
        'home-banners',
    ];

    foreach ($routes as $route) {
        $this->actingAs($this->admin)
            ->get('/app/' . $route)
            ->assertOk();
    }
});

test('admin can open marketplace order details', function (): void {
    $buyer = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $order = MarketplaceOrder::factory()->create([
        'tenant_id' => $this->tenant->id,
        'buyer_user_id' => $buyer->id,
    ]);

    $this->actingAs($this->admin)
        ->get('/app/marketplace-orders/' . $order->id)
        ->assertOk()
        ->assertSee($order->order_number);
});

test('platform panel uses a separate PlatformUser guard', function (): void {
    $platformUser = PlatformUser::factory()->create();

    $this->actingAs($platformUser, 'platform')
        ->get('/platform')
        ->assertOk()
        ->assertSee('SIMS-SSB Platform');

    $this->actingAs($this->admin)
        ->get('/platform')
        ->assertRedirect('/login-redirect');
});

test('tenant login accepts email only', function (): void {
    $this->get('/app/login')
        ->assertOk()
        ->assertSee('Email')
        ->assertDontSee('Email atau NISN')
        ->assertDontSee('Username');
});

test('student remains denied from tenant web while coach has baseline access', function (): void {
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $coach = User::factory()->asCoach()->create(['tenant_id' => $this->tenant->id]);

    $this->actingAs($student)
        ->get('/app/dashboard')
        ->assertForbidden();

    $this->actingAs($coach)
        ->get('/app/dashboard')
        ->assertOk();
});

test('admin can open the bulk schedule page with its guided form', function (): void {
    $this->actingAs($this->admin)
        ->get('/app/jadwal-latihan/massal')
        ->assertOk()
        ->assertSee('Tim latihan')
        ->assertSee('Matriks jadwal mingguan')
        ->assertSee('Pilih tim dan pastikan periode aktif tersedia');
});
