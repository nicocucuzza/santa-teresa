<?php

namespace Database\Factories;

use App\Models\Cost;
use App\Models\Variant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cost>
 */
class CostFactory extends Factory
{
    public function definition(): array
    {
        $baseCost = fake()->randomFloat(2, 10, 200);
        $importCost = fake()->randomFloat(2, 0, 100);
        $packagingCost = fake()->randomFloat(2, 0, 50);

        return [
            'variant_id' => Variant::factory(),
            'base_cost' => $baseCost,
            'import_cost' => $importCost,
            'packaging_cost' => $packagingCost,
            'total_cost' => round($baseCost + $importCost + $packagingCost, 2),
            'created_at' => now(),
        ];
    }
}
