<?php

namespace Database\Factories;

use App\Models\Distribution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Distribution>
 */
class DistributionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recipient_id' => User::factory(),
            'destination' => fake()->city(),
            'type' => fake()->randomElement(['RUTA-A', 'RUTA-B', 'DIRECTO']),
            'is_direct' => false,
            'source_id' => null,
            'source_type' => null,
            'notes' => fake()->optional()->sentence(),
            'status' => fake()->randomElement(['pending', 'in_transit', 'distributed']),
            'confirmed_returned_gps_count' => 0,
        ];
    }

    /** Distribution que ya fue despachada. */
    public function distributed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'distributed',
        ]);
    }

    /** Distribution en tránsito. */
    public function inTransit(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'in_transit',
        ]);
    }
}
