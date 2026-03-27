<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PricingSimulationRequest;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;

final class PricingSimulationController extends Controller
{
    private const CALCULATION_SCALE = 12;

    private const OUTPUT_SCALE = 6;

    public function __invoke(PricingSimulationRequest $request, PricingService $pricingService): JsonResponse
    {
        $validated = $request->validated();
        $paymentMethodConfiguration = config('pricing.payment_methods.'.$validated['payment_method'], []);
        $pricingOverrides = array_merge([
            'gateway_fee' => (string) ($paymentMethodConfiguration['gateway_fee'] ?? config('pricing.defaults.gateway_fee', '0')),
            'financing_fee' => (string) ($paymentMethodConfiguration['financing_fee'] ?? config('pricing.defaults.financing_fee', '0')),
        ], $validated['overrides'] ?? []);
        $effectiveConfiguration = array_merge(config('pricing.defaults', []), $pricingOverrides);

        $pricing = $pricingService->calculate(
            cost: (string) $validated['cost'],
            price: (string) $validated['price'],
            overrides: $pricingOverrides,
        );

        $normalizedPrice = (string) $validated['price'];
        $ivaAmount = $this->calculateAmount($normalizedPrice, (string) ($effectiveConfiguration['iva'] ?? '0'));
        $iibbAmount = $this->calculateAmount($normalizedPrice, (string) ($effectiveConfiguration['iibb'] ?? '0'));

        return response()->json([
            'fees' => $pricing->fees,
            'taxes' => $pricing->taxes,
            'iva_amount' => $ivaAmount,
            'iibb_amount' => $iibbAmount,
            'profit_before_income_tax' => $pricing->profitBeforeIncomeTax,
            'income_tax' => $pricing->incomeTax,
            'profit' => $pricing->profit,
            'margin' => $pricing->margin,
        ]);
    }

    private function calculateAmount(string $price, string $rate): string
    {
        $normalizedRate = $this->normalizeRate($rate);
        $amount = bcmul($price, $normalizedRate, self::CALCULATION_SCALE);

        return $this->roundForOutput($amount);
    }

    private function normalizeRate(string $rate): string
    {
        if (bccomp($rate, '1', self::CALCULATION_SCALE) === 1 || bccomp($rate, '-1', self::CALCULATION_SCALE) === -1) {
            return bcdiv($rate, '100', self::CALCULATION_SCALE);
        }

        return $rate;
    }

    private function roundForOutput(string $value): string
    {
        $adjustment = '0.'.str_repeat('0', self::OUTPUT_SCALE).'5';

        if (bccomp($value, '0', self::CALCULATION_SCALE) < 0) {
            return bcsub($value, $adjustment, self::OUTPUT_SCALE);
        }

        return bcadd($value, $adjustment, self::OUTPUT_SCALE);
    }
}
