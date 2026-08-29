<?php

namespace Database\Factories;

use App\Models\CalendarEvent;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarEvent>
 */
class CalendarEventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $start = now()->toDateString();

        return [
            'tenant_id' => Tenant::factory(),
            'squad_id' => null,
            'type' => CalendarEvent::TYPE_EVENT,
            'title' => fake()->sentence(3),
            'starts_on' => $start,
            'ends_on' => $start,
            'affects_training' => false,
        ];
    }

    public function holiday(): static
    {
        return $this->state(fn (): array => [
            'type' => CalendarEvent::TYPE_HOLIDAY,
            'title' => 'Libur Latihan',
            'affects_training' => true,
        ]);
    }
}
