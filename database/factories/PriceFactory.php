<?php

namespace Database\Factories;

use App\Models\Price;
use App\Models\Variant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Price>
 */
class PriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'variant_id' => Variant::factory(),
            'price' => fake()->randomFloat(2, 20, 500),
            'created_at' => now(),
        ];
    }
}
