<?php

namespace App\DTOs;

final readonly class PricingResultData
{
    public function __construct(
        public string $fees,
        public string $taxes,
        public string $netRevenue,
        public string $profit,
        public string $margin,
    ) {
    }
}
