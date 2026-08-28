<?php

namespace Database\Factories;

use App\Models\AgeGroup;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgeGroup>
 */
class AgeGroupFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $code = 'U-' . fake()->unique()->numberBetween(8, 20);

        return [
            'tenant_id' => Tenant::factory(),
            'code' => $code,
            'name' => "Kelompok {$code}",
            'min_birth_year' => null,
            'max_birth_year' => null,
            'is_active' => true,
        ];
    }

    public function birthYears(int $min, int $max): static
    {
        return $this->state([
            'min_birth_year' => $min,
            'max_birth_year' => $max,
        ]);
    }
}
