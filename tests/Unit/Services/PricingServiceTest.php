<?php

namespace Tests\Unit\Services;

use App\DTOs\PricingResultData;
use App\Services\PricingService;
use Tests\TestCase;

final class PricingServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pricing.defaults' => [
                'iva' => '0.105',
                'iibb' => '0.03',
                'ganancias' => '0.15',
                'gateway_fee' => '0.0422',
                'financing_fee' => '0',
            ],
        ]);
    }

    public function test_it_matches_the_real_business_scenario_within_a_small_rounding_tolerance(): void
    {
        $service = new PricingService();
        $results = [];
        $scenarios = [
            'card_1c' => [
                'price' => '49990',
                'gateway_fee' => '0.0422',
                'financing_fee' => '0',
                'iva' => '0.105',
                'iibb' => '0.03',
                'ganancias' => '0.15',
                'expected_profit' => 18737.0,
                'expected_margin' => 0.37,
            ],
            'card_3c' => [
                'price' => '49990',
                'gateway_fee' => '0.0422',
                'financing_fee' => '0.1388',
                'iva' => '0.105',
                'iibb' => '0.03',
                'ganancias' => '0.15',
                'expected_profit' => 14634.0,
                'expected_margin' => 0.29,
            ],
            'transfer' => [
                'price' => '42492',
                'gateway_fee' => '0.0242',
                'financing_fee' => '0',
                'iva' => '0.105',
                'iibb' => '0.03',
                'ganancias' => '0.15',
                'expected_profit' => 14144.0,
                'expected_margin' => 0.33,
            ],
        ];

        foreach ($scenarios as $paymentMethod => $scenario) {
            $result = $service->calculate(
                cost: '19087',
                price: $scenario['price'],
                overrides: [
                    'iva' => $scenario['iva'],
                    'iibb' => $scenario['iibb'],
                    'ganancias' => $scenario['ganancias'],
                    'gateway_fee' => $scenario['gateway_fee'],
                    'financing_fee' => $scenario['financing_fee'],
                ],
            );

            $results[$paymentMethod] = $result;

            $this->assertInstanceOf(PricingResultData::class, $result);
            $this->assertEqualsWithDelta(
                $scenario['expected_profit'],
                (float) $result->profit,
                100.0,
                sprintf('%s profit is outside the expected range', $paymentMethod),
            );
            $this->assertEqualsWithDelta(
                $scenario['expected_margin'],
                (float) $result->margin,
                0.02,
                sprintf('%s margin is outside the expected range', $paymentMethod),
            );
        }

        $this->assertNotSame($results['card_1c']->fees, $results['card_3c']->fees);
        $this->assertNotSame($results['card_1c']->profit, $results['card_3c']->profit);
        $this->assertNotSame($results['card_1c']->profit, $results['transfer']->profit);
        $this->assertNotSame($results['card_3c']->profit, $results['transfer']->profit);
    }

    public function test_it_never_applies_income_tax_when_profit_before_income_tax_is_negative(): void
    {
        $result = (new PricingService())->calculate(
            cost: '150.00',
            price: '100.00',
            overrides: [
                'iva' => '0',
                'iibb' => '0',
                'ganancias' => '0.15',
                'gateway_fee' => '0',
                'financing_fee' => '0',
            ],
        );

        $this->assertSame('-50.000000', $result->profitBeforeIncomeTax);
        $this->assertSame('0.000000', $result->incomeTax);
        $this->assertSame('-50.000000', $result->profit);
    }

    public function test_it_returns_zero_margin_when_price_is_zero(): void
    {
        $result = (new PricingService())->calculate(
            cost: '0.00',
            price: '0.00',
            overrides: [
                'iva' => '0',
                'iibb' => '0',
                'ganancias' => '0',
                'gateway_fee' => '0',
                'financing_fee' => '0',
            ],
        );

        $this->assertSame('0.000000', $result->fees);
        $this->assertSame('0.000000', $result->taxes);
        $this->assertSame('0.000000', $result->profitBeforeIncomeTax);
        $this->assertSame('0.000000', $result->incomeTax);
        $this->assertSame('0.000000', $result->profit);
        $this->assertSame('0.000000', $result->margin);
    }

    public function test_profit_is_always_profit_before_income_tax_minus_income_tax(): void
    {
        $result = (new PricingService())->calculate(
            cost: '19087',
            price: '49990',
            overrides: [
                'iva' => '0.105',
                'iibb' => '0.03',
                'ganancias' => '0.15',
                'gateway_fee' => '0.0422',
                'financing_fee' => '0',
            ],
        );

        $expectedProfit = bcsub($result->profitBeforeIncomeTax, $result->incomeTax, 6);

        $this->assertSame($expectedProfit, $result->profit);
    }

    public function test_it_accepts_percentage_style_inputs_without_breaking_rate_based_calculations(): void
    {
        $rateBasedResult = (new PricingService())->calculate(
            cost: '19087',
            price: '49990',
            overrides: [
                'iva' => '0.105',
                'iibb' => '0.03',
                'ganancias' => '0.15',
                'gateway_fee' => '0.0422',
                'financing_fee' => '0',
            ],
        );

        $percentageStyleResult = (new PricingService())->calculate(
            cost: '19087',
            price: '49990',
            overrides: [
                'iva' => '10.5',
                'iibb' => '3',
                'ganancias' => '15',
                'gateway_fee' => '4.22',
                'financing_fee' => '0',
            ],
        );

        $this->assertSame($rateBasedResult->fees, $percentageStyleResult->fees);
        $this->assertSame($rateBasedResult->taxes, $percentageStyleResult->taxes);
        $this->assertSame($rateBasedResult->profit, $percentageStyleResult->profit);
        $this->assertSame($rateBasedResult->margin, $percentageStyleResult->margin);
    }
}
