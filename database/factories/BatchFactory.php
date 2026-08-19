<?php

namespace Database\Factories;

use App\Enums\AgeCategory;
use App\Models\Batch;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $ageCategory = fake()->randomElement(AgeCategory::cases());

        return [
            'tenant_id' => Tenant::factory(),
            'coach_id' => null,
            'name' => $ageCategory->value . ' ' . fake()->randomElement(['Pagi', 'Sore', 'A', 'B']),
            'age_category' => $ageCategory,
            'description' => fake()->optional()->sentence(),
        ];
    }
}
