<?php

return [
    'payment_methods' => [
        'card_1' => env('PRICING_PAYMENT_CARD_1', '0.0422'),
        'card_3' => env('PRICING_PAYMENT_CARD_3', '0.1388'),
        'card_6' => env('PRICING_PAYMENT_CARD_6', '0.23'),
        'transfer' => env('PRICING_PAYMENT_TRANSFER', '0.0242'),
        'cash' => env('PRICING_PAYMENT_CASH', '0'),
    ],
    'taxes' => [
        'iva' => env('PRICING_TAX_IVA', '0.21'),
        'iibb' => env('PRICING_TAX_IIBB', '0.03'),
        'ganancias' => env('PRICING_TAX_GANANCIAS', '0.015'),
    ],
];
