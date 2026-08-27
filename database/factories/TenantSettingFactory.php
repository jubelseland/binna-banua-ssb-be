<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\TenantSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantSetting>
 */
class TenantSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'latitude' => fake()->optional()->latitude(),
            'longitude' => fake()->optional()->longitude(),
            'attendance_radius_meters' => fake()->optional()->numberBetween(50, 500),
            'timezone' => 'Asia/Makassar',
            'primary_color' => fake()->optional()->hexColor(),
            'secondary_color' => fake()->optional()->hexColor(),
            'portal_url' => fake()->optional()->url(),
            'attendance_face_matching_enabled' => true,
        ];
    }
}
