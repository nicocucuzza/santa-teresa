<?php

namespace App\Services;

use App\DTOs\PricingResultData;
use App\DTOs\TaxConfigurationData;
use InvalidArgumentException;

final class PricingService
{
    private const CALCULATION_SCALE = 12;

    private const OUTPUT_SCALE = 6;

    public function calculate(
        string $cost,
        string $price,
        string $paymentMethod,
        TaxConfigurationData $taxConfiguration,
    ): PricingResultData {
        $paymentFee = config("pricing.payment_methods.{$paymentMethod}");

        if ($paymentFee === null) {
            throw new InvalidArgumentException("Unsupported payment method [{$paymentMethod}].");
        }

        $normalizedCost = $this->asDecimal($cost);
        $normalizedPrice = $this->asDecimal($price);
        $normalizedPaymentFee = $this->asDecimal($paymentFee);
        $taxRate = $this->add(
            $this->add($this->asDecimal($taxConfiguration->iva), $this->asDecimal($taxConfiguration->iibb)),
            $this->asDecimal($taxConfiguration->ganancias),
        );

        $fees = $this->multiply($normalizedPrice, $normalizedPaymentFee);
        $taxes = $this->multiply($normalizedPrice, $taxRate);
        $netRevenue = $this->subtract($this->subtract($normalizedPrice, $fees), $taxes);
        $profit = $this->subtract($netRevenue, $normalizedCost);
        $margin = $this->divide($profit, $normalizedPrice);

        return new PricingResultData(
            fees: $this->roundForOutput($fees),
            taxes: $this->roundForOutput($taxes),
            netRevenue: $this->roundForOutput($netRevenue),
            profit: $this->roundForOutput($profit),
            margin: $this->roundForOutput($margin),
        );
    }

    private function add(string $left, string $right): string
    {
        return bcadd($left, $right, self::CALCULATION_SCALE);
    }

    private function subtract(string $left, string $right): string
    {
        return bcsub($left, $right, self::CALCULATION_SCALE);
    }

    private function multiply(string $left, string $right): string
    {
        return bcmul($left, $right, self::CALCULATION_SCALE);
    }

    private function divide(string $left, string $right): string
    {
        return bcdiv($left, $right, self::CALCULATION_SCALE);
    }

    private function roundForOutput(string $value): string
    {
        $adjustment = '0.'.str_repeat('0', self::OUTPUT_SCALE).'5';

        if (bccomp($value, '0', self::CALCULATION_SCALE) < 0) {
            return bcsub($value, $adjustment, self::OUTPUT_SCALE);
        }

        return bcadd($value, $adjustment, self::OUTPUT_SCALE);
    }

    private function asDecimal(string|int|float $value): string
    {
        return (string) $value;
    }
}
