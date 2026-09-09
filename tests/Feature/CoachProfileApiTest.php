<?php

use App\Models\CoachSquadAssignment;
use App\Models\Squad;
use App\Models\Tenant;
use App\Models\User;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->coach = User::factory()->asCoach()->create(['tenant_id' => $this->tenant->id]);
});

test('coach profile returns the active teams instead of specialization', function (): void {
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Tim U-12',
        'code' => 'U12',
    ]);
    CoachSquadAssignment::factory()->create([
        'tenant_id' => $this->tenant->id,
        'coach_profile_id' => $this->coach->coachProfile->id,
        'squad_id' => $squad->id,
    ]);
    $token = $this->coach->createToken('coach-profile')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/pwa/coach/me')
        ->assertOk()
        ->assertJsonPath('data.teams.0.id', $squad->id)
        ->assertJsonPath('data.teams.0.name', 'Tim U-12')
        ->assertJsonPath('data.teams.0.code', 'U12')
        ->assertJsonMissingPath('data.specialization');

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.profiles.coach.teams.0.name', 'Tim U-12')
        ->assertJsonMissingPath('data.profiles.coach.specialization');
});
