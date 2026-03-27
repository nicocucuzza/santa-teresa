<?php

namespace App\DTOs;

final readonly class TaxConfigurationData
{
    public function __construct(
        public string $iva,
        public string $iibb,
        public string $ganancias,
    ) {
    }
}
