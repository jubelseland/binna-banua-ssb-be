<?php

namespace Database\Factories;

use App\Models\PlayerRegistration;
use App\Models\PlayerRegistrationStatusHistory;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlayerRegistrationStatusHistory>
 */
class PlayerRegistrationStatusHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'player_registration_id' => PlayerRegistration::factory(),
            'from_status' => null,
            'to_status' => PlayerRegistration::STATUS_SUBMITTED,
            'changed_by' => null,
            'note' => null,
            'metadata' => null,
        ];
    }
}
