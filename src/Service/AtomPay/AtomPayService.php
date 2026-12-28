<?php
declare(strict_types=1);

namespace App\Service\AtomPay;

use RuntimeException;

/**
 * Creates an order through the OTSv2 ORDER_API.
 */
class AtomPayService
{
    private AtomGcmCryptoService $crypto;

    private AtomOAuthService $oauth;

    private ?array $lastRequestPayload = null;

    /**
     * @param \App\Service\AtomPay\AtomGcmCryptoService $crypto Payload encryption.
     * @param \App\Service\AtomPay\AtomOAuthService $oauth Token exchange.
     */
    public function __construct(AtomGcmCryptoService $crypto, AtomOAuthService $oauth)
    {
        $this->crypto = $crypto;
        $this->oauth = $oauth;
    }

    /**
     * @return array|null Plain payload of the last order request.
     */
    public function getLastRequestPayload(): ?array
    {
        return $this->lastRequestPayload;
    }

    /**
     * @param array $config The `AtomPay` configuration block.
     * @param string $txnId Unique merchant transaction id.
     * @param string $date Transaction date, `Y-m-d H:i:s`.
     * @return string Order id, passed to the checkout script as `atomTokenId`.
     * @throws \RuntimeException When configuration is incomplete or the gateway rejects the order.
     */
    public function requestTokenId(array $config, string $txnId, string $date): string
    {
        $required = ['merchId', 'clientSecret', 'product', 'oauthUrl', 'orderUrl', 'reqEncKey', 'respEncKey'];
        foreach ($required as $key) {
            if (empty($config[$key])) {
                throw new RuntimeException('Missing AtomPay configuration: ' . $key);
            }
        }

        $token = $this->oauth->getAccessToken(
            $config['oauthUrl'],
            $config['merchId'],
            $config['clientSecret'],
            $config['cacertPath'] ?? ''
        );

        if (!$token['success']) {
            throw new RuntimeException('Failed to obtain access token: ' . $token['error']);
        }

        $this->lastRequestPayload = $this->buildPayload($config, $txnId, $date);
        $encData = $this->crypto->encrypt(
            (string)json_encode($this->lastRequestPayload, JSON_UNESCAPED_SLASHES),
            $config['reqEncKey']
        );

        $response = $this->postToGateway($config, $encData, $token['access_token']);

        return $this->parseResponse($response, $config['respEncKey']);
    }

    /**
     * @param array $config The `AtomPay` configuration block.
     * @param string $txnId Unique merchant transaction id.
     * @param string $date Transaction date.
     * @return array
     */
    private function buildPayload(array $config, string $txnId, string $date): array
    {
        return [
            'payInstrument' => [
                'headDetails' => [
                    'version' => 'OTSv1.1',
                    'api' => 'ORDER_API',
                    'platform' => 'FLASH',
                ],
                'merchDetails' => [
                    'merchId' => $config['merchId'],
                    'merchTxnId' => $txnId,
                    'merchTxnDate' => $date,
                ],
                'payDetails' => [
                    'amount' => $config['defaultAmount'],
                    'product' => $config['product'],
                    'custAccNo' => $config['custAccNo'],
                    'txnCurrency' => $config['txnCurrency'],
                    'prodDetails' => [
                        [
                            'prodName' => $config['product'],
                            'prodAmount' => $config['defaultAmount'],
                        ],
                    ],
                ],
                'custDetails' => [
                    'custEmail' => $config['custEmail'],
                    'custMobile' => $config['custMobile'],
                ],
                'extras' => [
                    'udf1' => $config['udf1'],
                    'udf2' => $config['udf2'],
                    'udf3' => $config['udf3'],
                    'udf4' => $config['udf4'],
                    'udf5' => $config['udf5'],
                ],
            ],
        ];
    }

    /**
     * @param array $config The `AtomPay` configuration block.
     * @param string $encData Encrypted order payload.
     * @param string $accessToken Bearer token.
     * @return string Raw response body.
     * @throws \RuntimeException On transport or HTTP failure.
     */
    private function postToGateway(array $config, string $encData, string $accessToken): string
    {
        $postData = 'encData=' . urlencode($encData) . '&merchId=' . urlencode($config['merchId']);

        $options = [
            CURLOPT_URL => $config['orderUrl'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/x-www-form-urlencoded',
                'Content-Length: ' . strlen($postData),
            ],
        ];

        if (!empty($config['cacertPath']) && is_file($config['cacertPath'])) {
            $options[CURLOPT_CAINFO] = $config['cacertPath'];
        }

        $curl = curl_init();
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($curlError !== '') {
            throw new RuntimeException('AtomPay order request failed: ' . $curlError);
        }

        if ($httpCode !== 200) {
            throw new RuntimeException('AtomPay order request returned HTTP ' . $httpCode);
        }

        return (string)$response;
    }

    /**
     * @param string $response Raw JSON or `merchId=..&encData=..` body.
     * @param string $respEncKey Response decryption key.
     * @return string Order id.
     * @throws \RuntimeException When the response is unreadable or the order is rejected.
     */
    private function parseResponse(string $response, string $respEncKey): string
    {
        if (strpos($response, 'merchId=') !== false && strpos($response, 'encData=') !== false) {
            parse_str($response, $parsed);

            if (!isset($parsed['encData']) || !is_string($parsed['encData'])) {
                throw new RuntimeException('encData not found in AtomPay response');
            }

            $response = $this->crypto->decrypt($parsed['encData'], $respEncKey);
        }

        $data = json_decode($response, true);

        if (!is_array($data)) {
            throw new RuntimeException('Failed to parse AtomPay response');
        }

        if (!empty($data['orderId'])) {
            return (string)$data['orderId'];
        }

        $details = $data['responseDetails'] ?? [];

        if (($details['txnStatusCode'] ?? null) === 'OTS0000' && !empty($data['atomTokenId'])) {
            return (string)$data['atomTokenId'];
        }

        throw new RuntimeException(sprintf(
            'AtomPay order request was rejected: %s (code: %s)',
            $details['message'] ?? 'Transaction failed',
            $details['txnStatusCode'] ?? 'UNKNOWN'
        ));
    }
}
