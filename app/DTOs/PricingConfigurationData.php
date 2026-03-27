<?php

namespace App\DTOs;

final readonly class PricingConfigurationData
{
    public function __construct(
        public string $iva,
        public string $iibb,
        public string $ganancias,
        public string $gatewayFee,
        public string $financingFee,
    ) {
    }
}
