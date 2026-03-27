<?php

return [
    'payment_methods' => [
        'card_1c' => [
            'gateway_fee' => '0.0422',
            'financing_fee' => '0',
        ],
        'card_3c' => [
            'gateway_fee' => '0.0422',
            'financing_fee' => '0.1388',
        ],
        'card_6c' => [
            'gateway_fee' => '0.0422',
            'financing_fee' => '0.2300',
        ],
        'transfer' => [
            'gateway_fee' => '0.0242',
            'financing_fee' => '0',
        ],
        'cash' => [
            'gateway_fee' => '0',
            'financing_fee' => '0',
        ],
    ],
    'defaults' => [
        'iva' => '0.105',
        'iibb' => '0.03',
        'ganancias' => '0.15',
        'gateway_fee' => '0.0422',
        'financing_fee' => '0',
    ],
];
