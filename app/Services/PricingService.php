<?php

namespace App\Services;

use App\DTOs\PricingConfigurationData;
use App\DTOs\PricingResultData;

final class PricingService
{
    private const CALCULATION_SCALE = 12;

    private const OUTPUT_SCALE = 6;

    public function calculate(string $cost, string $price, array $overrides = []): PricingResultData
    {
        $normalizedCost = $this->asDecimal($cost);
        $normalizedPrice = $this->asDecimal($price);
        $configuration = $this->resolveConfiguration($overrides);

        $gatewayFeePercentage = $configuration->gatewayFee;
        $financingFeePercentage = $configuration->financingFee;
        $totalFeePercentage = bccomp($financingFeePercentage, '0', self::CALCULATION_SCALE) > 0
            ? $financingFeePercentage
            : $gatewayFeePercentage;
        $feeRate = $this->percentageToRate($totalFeePercentage);
        $fees = $this->multiply($normalizedPrice, $feeRate);

        $ivaPercentage = $configuration->iva;
        $iibbPercentage = $configuration->iibb;
        $ivaRate = $this->percentageToRate($ivaPercentage);
        $ivaAmount = $this->multiply($normalizedPrice, $ivaRate);
        $iibbRate = $this->percentageToRate($iibbPercentage);
        $iibbAmount = $this->multiply($normalizedPrice, $iibbRate);
        $totalTaxPercentage = $this->add($ivaPercentage, $iibbPercentage);
        $taxRate = $this->percentageToRate($totalTaxPercentage);
        $taxes = $this->add($ivaAmount, $iibbAmount);

        $priceAfterCost = $this->subtract($normalizedPrice, $normalizedCost);
        $priceAfterFees = $this->subtract($priceAfterCost, $fees);
        $profitBeforeIncomeTax = $this->subtract($priceAfterFees, $taxes);

        $gananciasPercentage = $configuration->ganancias;
        $incomeTaxRate = $this->percentageToRate($gananciasPercentage);
        $taxableProfit = bccomp($profitBeforeIncomeTax, '0', self::CALCULATION_SCALE) < 0 ? '0' : $profitBeforeIncomeTax;
        $incomeTax = $this->multiply($taxableProfit, $incomeTaxRate);

        $finalProfit = $this->subtract($profitBeforeIncomeTax, $incomeTax);
        $margin = bccomp($normalizedPrice, '0', self::CALCULATION_SCALE) === 0
            ? '0'
            : $this->divide($finalProfit, $normalizedPrice);

        return new PricingResultData(
            fees: $this->roundForOutput($fees),
            taxes: $this->roundForOutput($taxes),
            profitBeforeIncomeTax: $this->roundForOutput($profitBeforeIncomeTax),
            incomeTax: $this->roundForOutput($incomeTax),
            profit: $this->roundForOutput($finalProfit),
            margin: $this->roundForOutput($margin),
        );
    }

    private function resolveConfiguration(array $overrides): PricingConfigurationData
    {
        $defaults = config('pricing.defaults', []);

        return new PricingConfigurationData(
            iva: $this->resolveValue('iva', $overrides, $defaults),
            iibb: $this->resolveValue('iibb', $overrides, $defaults),
            ganancias: $this->resolveValue('ganancias', $overrides, $defaults),
            gatewayFee: $this->resolveValue('gateway_fee', $overrides, $defaults),
            financingFee: $this->resolveValue('financing_fee', $overrides, $defaults),
        );
    }

    private function resolveValue(string $key, array $overrides, array $defaults): string
    {
        if (array_key_exists($key, $overrides)) {
            return $this->asDecimal($overrides[$key]);
        }

        return $this->asDecimal($defaults[$key] ?? '0');
    }

    private function percentageToRate(string $percentage): string
    {
        if (bccomp($percentage, '1', self::CALCULATION_SCALE) === 1 || bccomp($percentage, '-1', self::CALCULATION_SCALE) === -1) {
            return $this->divide($percentage, '100');
        }

        return $this->asDecimal($percentage);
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
