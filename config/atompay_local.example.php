<?php
/*
 * Copy to atompay.php (git-ignored) and fill in the values issued by
 * NTT DATA Payment Services. Keys listed here override config/atompay.php.
 */
return [
    'AtomPay' => [
        'merchId' => 'YOUR_MERCHANT_ID',
        'clientSecret' => 'YOUR_CLIENT_SECRET',
        'product' => 'YOUR_PRODUCT_CODE',
        'oauthUrl' => 'YOUR_OAUTH_TOKEN_URL',
        'orderUrl' => 'YOUR_ORDER_API_URL',
        'reqEncKey' => 'YOUR_BASE64_REQUEST_KEY',
        'respEncKey' => 'YOUR_BASE64_RESPONSE_KEY',
        'returnUrl' => 'http://localhost:8765/response',
    ],
];
