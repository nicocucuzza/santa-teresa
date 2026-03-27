<?php

namespace Database\Factories;

use App\Models\Import;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Import>
 */
class ImportFactory extends Factory
{
    public function definition(): array
    {
        $taxes = fake()->randomFloat(2, 10, 100);
        $courier = fake()->randomFloat(2, 10, 100);
        $otherCosts = fake()->randomFloat(2, 0, 50);

        return [
            'purchase_order_id' => PurchaseOrder::factory(),
            'taxes' => $taxes,
            'courier' => $courier,
            'other_costs' => $otherCosts,
            'total' => round($taxes + $courier + $otherCosts, 2),
        ];
    }
}
