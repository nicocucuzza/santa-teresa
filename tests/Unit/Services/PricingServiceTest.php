<?php

namespace Tests\Unit\Services;

use App\DTOs\PricingResultData;
use App\DTOs\TaxConfigurationData;
use App\Services\PricingService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PricingServiceTest extends TestCase
{
    #[DataProvider('paymentMethodProvider')]
    public function test_it_calculates_pricing_for_each_payment_method(
        string $paymentMethod,
        string $expectedFees,
        string $expectedTaxes,
        string $expectedNetRevenue,
        string $expectedProfit,
        string $expectedMargin,
    ): void {
        $result = (new PricingService())->calculate(
            cost: '40.00',
            price: '100.00',
            paymentMethod: $paymentMethod,
            taxConfiguration: new TaxConfigurationData(
                iva: '0.21',
                iibb: '0.03',
                ganancias: '0.015',
            ),
        );

        $this->assertInstanceOf(PricingResultData::class, $result);
        $this->assertSame($expectedFees, $result->fees);
        $this->assertSame($expectedTaxes, $result->taxes);
        $this->assertSame($expectedNetRevenue, $result->netRevenue);
        $this->assertSame($expectedProfit, $result->profit);
        $this->assertSame($expectedMargin, $result->margin);
    }

    public function test_cash_has_zero_fees(): void
    {
        $result = (new PricingService())->calculate(
            cost: '40.00',
            price: '100.00',
            paymentMethod: 'cash',
            taxConfiguration: new TaxConfigurationData(
                iva: '0.21',
                iibb: '0.03',
                ganancias: '0.015',
            ),
        );

        $this->assertSame('0.000000', $result->fees);
    }

    public function test_card_6_applies_the_high_fee_configuration(): void
    {
        $result = (new PricingService())->calculate(
            cost: '40.00',
            price: '100.00',
            paymentMethod: 'card_6',
            taxConfiguration: new TaxConfigurationData(
                iva: '0.21',
                iibb: '0.03',
                ganancias: '0.015',
            ),
        );

        $this->assertSame('23.000000', $result->fees);
        $this->assertSame('11.500000', $result->profit);
    }

    public function test_it_calculates_margin_as_profit_divided_by_price(): void
    {
        $result = (new PricingService())->calculate(
            cost: '80.00',
            price: '250.00',
            paymentMethod: 'transfer',
            taxConfiguration: new TaxConfigurationData(
                iva: '0.21',
                iibb: '0.03',
                ganancias: '0.015',
            ),
        );

        $this->assertSame('6.050000', $result->fees);
        $this->assertSame('63.750000', $result->taxes);
        $this->assertSame('180.200000', $result->netRevenue);
        $this->assertSame('100.200000', $result->profit);
        $this->assertSame('0.400800', $result->margin);
    }

    public static function paymentMethodProvider(): array
    {
        return [
            'card_1' => ['card_1', '4.220000', '25.500000', '70.280000', '30.280000', '0.302800'],
            'card_3' => ['card_3', '13.880000', '25.500000', '60.620000', '20.620000', '0.206200'],
            'card_6' => ['card_6', '23.000000', '25.500000', '51.500000', '11.500000', '0.115000'],
            'transfer' => ['transfer', '2.420000', '25.500000', '72.080000', '32.080000', '0.320800'],
            'cash' => ['cash', '0.000000', '25.500000', '74.500000', '34.500000', '0.345000'],
        ];
    }
}
