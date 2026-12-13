<?php
return [
    'pos_id' => env('PAYU_POS_ID'),
    'md5' => env('PAYU_MD5_KEY'),
    'client_id' => env('PAYU_CLIENT_ID'),
    'client_secret' => env('PAYU_CLIENT_SECRET'),
    'environment' => env('PAYU_ENVIRONMENT', 'sandbox'), // Możliwe wartości: 'sandbox', 'secure'
];
