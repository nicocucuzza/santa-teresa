<?php

namespace Database\Factories;

use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'supplier' => fake()->company(),
            'currency' => fake()->randomElement(['USD', 'ARS', 'EUR']),
            'created_at' => now(),
        ];
    }
}
