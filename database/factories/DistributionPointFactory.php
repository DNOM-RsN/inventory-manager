<?php

namespace Database\Factories;

use App\Models\DistributionPoint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistributionPoint>
 */
class DistributionPointFactory extends Factory
{
    protected $model = DistributionPoint::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Branch',
            'type' => fake()->randomElement(['Financiera', 'Dealer', 'Taller', 'Bodega']),
            'address' => fake()->address(),
            'contact_name' => fake()->name(),
            'contact_phone' => fake()->phoneNumber(),
        ];
    }
}
