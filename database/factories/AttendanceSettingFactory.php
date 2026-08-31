<?php

namespace Database\Factories;

use App\Models\AttendanceSetting;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AttendanceSetting> */
class AttendanceSettingFactory extends Factory
{
    protected $model = AttendanceSetting::class;

    public function definition(): array
    {
        return ['tenant_id' => Tenant::factory(), 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100, 'require_selfie' => true, 'is_active' => true];
    }
}
