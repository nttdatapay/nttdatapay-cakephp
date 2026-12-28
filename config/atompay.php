<?php
/*
 * NTT DATA Payment Gateway (OTSv2) settings.
 *
 * Do not put credentials here. Set the environment variables, or copy
 * atompay_local.example.php to atompay_local.php (git-ignored).
 */
return [
    'AtomPay' => [
        'merchId' => env('ATOMPAY_MERCH_ID', ''),
        'clientSecret' => env('ATOMPAY_CLIENT_SECRET', ''),
        'product' => env('ATOMPAY_PRODUCT', ''),
        'oauthUrl' => env('ATOMPAY_OAUTH_URL', ''),
        'orderUrl' => env('ATOMPAY_ORDER_URL', ''),
        'reqEncKey' => env('ATOMPAY_REQ_ENC_KEY', ''),
        'respEncKey' => env('ATOMPAY_RESP_ENC_KEY', ''),
        'custEmail' => env('ATOMPAY_CUST_EMAIL', 'test@example.com'),
        'custMobile' => env('ATOMPAY_CUST_MOBILE', '9999999999'),
        'custAccNo' => env('ATOMPAY_CUST_ACC_NO', ''),
        'returnUrl' => env('ATOMPAY_RETURN_URL', 'http://localhost:8765/response'),
        'txnCurrency' => env('ATOMPAY_TXN_CURRENCY', 'INR'),
        'defaultAmount' => env('ATOMPAY_DEFAULT_AMOUNT', '10.00'),
        'udf1' => env('ATOMPAY_UDF1', ''),
        'udf2' => env('ATOMPAY_UDF2', ''),
        'udf3' => env('ATOMPAY_UDF3', ''),
        'udf4' => env('ATOMPAY_UDF4', ''),
        'udf5' => env('ATOMPAY_UDF5', ''),
        'checkoutScript' => env(
            'ATOMPAY_CHECKOUT_JS',
            'https://pgtest.atomtech.in/staticdata/ots/js/atomcheckout.js'
        ),
        'mode' => env('ATOMPAY_MODE', 'uat'),
        'cacertPath' => env('ATOMPAY_CACERT_PATH', ROOT . DS . 'bin' . DS . 'cacert.pem'),
    ],
];
