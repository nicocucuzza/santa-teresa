<?php

namespace App\Http\Controllers\Api;

use App\DTOs\TaxConfigurationData;
use App\Http\Controllers\Controller;
use App\Http\Requests\PricingSimulationRequest;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;

final class PricingSimulationController extends Controller
{
    public function __invoke(PricingSimulationRequest $request, PricingService $pricingService): JsonResponse
    {
        $validated = $request->validated();
        $pricing = $pricingService->calculate(
            cost: (string) $validated['cost'],
            price: (string) $validated['price'],
            paymentMethod: (string) $validated['payment_method'],
            taxConfiguration: new TaxConfigurationData(
                iva: (string) config('pricing.taxes.iva'),
                iibb: (string) config('pricing.taxes.iibb'),
                ganancias: (string) config('pricing.taxes.ganancias'),
            ),
        );

        return response()->json([
            'fees' => $pricing->fees,
            'taxes' => $pricing->taxes,
            'net_revenue' => $pricing->netRevenue,
            'profit' => $pricing->profit,
            'margin' => $pricing->margin,
        ]);
    }
}
