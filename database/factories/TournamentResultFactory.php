<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Tournament;
use App\Models\TournamentResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TournamentResult>
 */
class TournamentResultFactory extends Factory
{
    protected $model = TournamentResult::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'student_id' => Student::factory(),
            'match_date' => fake()->date(),
            'opponent' => fake()->optional()->company(),
            'result' => fake()->randomElement(['menang', 'kalah', 'seri']),
            'ranking' => fake()->optional()->randomElement(['Juara 1', 'Juara 2', '8 besar']),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
