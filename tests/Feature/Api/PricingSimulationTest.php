<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

final class PricingSimulationTest extends TestCase
{
    public function test_it_returns_a_pricing_simulation_as_json(): void
    {
        $response = $this->postJson('/api/pricing/simulate', [
            'cost' => '40.00',
            'price' => '100.00',
            'payment_method' => 'transfer',
        ]);

        $response->assertOk()->assertJson([
            'fees' => '2.420000',
            'taxes' => '25.500000',
            'net_revenue' => '72.080000',
            'profit' => '32.080000',
            'margin' => '0.320800',
        ]);
    }

    public function test_it_validates_required_fields_and_numeric_values(): void
    {
        $response = $this->postJson('/api/pricing/simulate', [
            'cost' => 'not-a-number',
            'payment_method' => '',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'cost',
            'price',
            'payment_method',
        ]);
    }

    public function test_it_rejects_unsupported_payment_methods(): void
    {
        $response = $this->postJson('/api/pricing/simulate', [
            'cost' => '40.00',
            'price' => '100.00',
            'payment_method' => 'crypto',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'payment_method',
        ]);
    }
}
