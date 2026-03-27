<?php

namespace App\DTOs;

final readonly class PricingResultData
{
    public function __construct(
        public string $fees,
        public string $taxes,
        public string $profitBeforeIncomeTax,
        public string $incomeTax,
        public string $profit,
        public string $margin,
    ) {
    }
}
