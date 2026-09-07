<?php

namespace Database\Factories;

use App\Models\InventoryAudit;
use App\Models\User;
use App\Models\Warehouse;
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
            'warehouse_id' => Warehouse::factory(),
            'status' => 'in_progress',
            'created_by' => User::factory(),
            'started_at' => now(),
        ];
    }
}
