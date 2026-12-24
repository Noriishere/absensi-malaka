<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $opensAt = now()->addDay()->setTime(19, 0);

        return [
            'period_id' => Period::factory(),
            'division_id' => null,
            'name' => 'Rapat '.fake()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'location' => 'Sekretariat UKM MALAKA',
            'check_in_opens_at' => $opensAt,
            'check_in_closes_at' => $opensAt->copy()->addHours(2),
            'late_after' => $opensAt->copy()->addMinutes(15),
            'archived_at' => null,
            'created_by' => User::factory()->admin(),
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_opens_at' => now()->subMinutes(10),
            'check_in_closes_at' => now()->addMinutes(50),
            'late_after' => now()->addMinutes(5),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'check_in_opens_at' => now()->subHours(3),
            'check_in_closes_at' => now()->subHour(),
            'late_after' => now()->subHours(2)->subMinutes(45),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }
}
