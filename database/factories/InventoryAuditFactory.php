<?php

namespace Database\Factories;

use App\Models\InventoryAudit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryAudit>
 */
class InventoryAuditFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Audit '.$this->faker->word(),
            'warehouse_id' => \App\Models\Warehouse::factory(),
            'status' => 'in_progress',
            'created_by' => \App\Models\User::factory(),
            'started_at' => now(),
        ];
    }
}
