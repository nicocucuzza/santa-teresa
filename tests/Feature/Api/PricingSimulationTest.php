<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

final class PricingSimulationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pricing.payment_methods' => [
                'card_1c' => [
                    'gateway_fee' => '0.0422',
                    'financing_fee' => '0',
                ],
                'card_3c' => [
                    'gateway_fee' => '0.0422',
                    'financing_fee' => '0.1388',
                ],
                'card_6c' => [
                    'gateway_fee' => '0.0422',
                    'financing_fee' => '0.2300',
                ],
                'transfer' => [
                    'gateway_fee' => '0.0242',
                    'financing_fee' => '0',
                ],
                'cash' => [
                    'gateway_fee' => '0',
                    'financing_fee' => '0',
                ],
            ],
            'pricing.defaults' => [
                'iva' => '0.105',
                'iibb' => '0.03',
                'ganancias' => '0.15',
                'gateway_fee' => '0.0422',
                'financing_fee' => '0',
            ],
        ]);
    }

    public function test_it_uses_the_selected_payment_method_configuration(): void
    {
        $card1cResponse = $this->postJson('/api/pricing/simulate', [
            'cost' => '19087',
            'price' => '49990',
            'payment_method' => 'card_1c',
        ]);

        $card3cResponse = $this->postJson('/api/pricing/simulate', [
            'cost' => '19087',
            'price' => '49990',
            'payment_method' => 'card_3c',
        ]);

        $card1cResponse->assertOk()->assertJsonStructure([
            'fees',
            'taxes',
            'iva_amount',
            'iibb_amount',
            'profit_before_income_tax',
            'income_tax',
            'profit',
            'margin',
        ]);
        $card3cResponse->assertOk();

        $card1cData = $card1cResponse->json();
        $card3cData = $card3cResponse->json();

        $this->assertNotSame($card1cData['fees'], $card3cData['fees']);
        $this->assertNotSame($card1cData['profit'], $card3cData['profit']);
        $this->assertGreaterThan((float) $card1cData['fees'], (float) $card3cData['fees']);
        $this->assertGreaterThan((float) $card3cData['profit'], (float) $card1cData['profit']);
    }

    public function test_it_applies_only_the_provided_overrides_on_top_of_the_payment_method_configuration(): void
    {
        $defaultResponse = $this->postJson('/api/pricing/simulate', [
            'cost' => '19087',
            'price' => '42492',
            'payment_method' => 'transfer',
        ]);

        $overriddenResponse = $this->postJson('/api/pricing/simulate', [
            'cost' => '19087',
            'price' => '42492',
            'payment_method' => 'transfer',
            'overrides' => [
                'gateway_fee' => '0.0500',
            ],
        ]);

        $defaultResponse->assertOk();
        $overriddenResponse->assertOk();

        $defaultData = $defaultResponse->json();
        $overriddenData = $overriddenResponse->json();

        $this->assertNotSame($defaultData['fees'], $overriddenData['fees']);
        $this->assertSame($defaultData['taxes'], $overriddenData['taxes']);
        $this->assertNotSame($defaultData['profit'], $overriddenData['profit']);
    }

    public function test_card_1c_and_card_3c_match_the_real_business_scenario_within_tolerance(): void
    {
        $card1cResponse = $this->postJson('/api/pricing/simulate', [
            'cost' => '19087',
            'price' => '49990',
            'payment_method' => 'card_1c',
        ]);

        $card3cResponse = $this->postJson('/api/pricing/simulate', [
            'cost' => '19087',
            'price' => '49990',
            'payment_method' => 'card_3c',
        ]);

        $card1cResponse->assertOk();
        $card3cResponse->assertOk();

        $card1cData = $card1cResponse->json();
        $card3cData = $card3cResponse->json();

        $this->assertEqualsWithDelta(18737.0, (float) $card1cData['profit'], 100.0);
        $this->assertEqualsWithDelta(0.37, (float) $card1cData['margin'], 0.02);
        $this->assertEqualsWithDelta(14634.0, (float) $card3cData['profit'], 100.0);
        $this->assertEqualsWithDelta(0.29, (float) $card3cData['margin'], 0.02);
    }

    public function test_it_validates_required_fields_and_override_numeric_values(): void
    {
        $response = $this->postJson('/api/pricing/simulate', [
            'cost' => 'not-a-number',
            'payment_method' => '',
            'overrides' => [
                'gateway_fee' => 'abc',
            ],
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'cost',
            'price',
            'payment_method',
            'overrides.gateway_fee',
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
