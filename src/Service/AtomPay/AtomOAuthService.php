<?php
declare(strict_types=1);

namespace App\Service\AtomPay;

/**
 * OAuth2 access token exchange for the OTSv2 ORDER_API.
 */
class AtomOAuthService
{
    /**
     * @param string $oauthUrl Token endpoint.
     * @param string $merchId Merchant id.
     * @param string $clientSecret Client secret.
     * @param string $cacertPath CA bundle; PHP's default is used when the file is absent.
     * @return array `success` plus `access_token`, `token_type`, `expires_in` or `error`.
     */
    public function getAccessToken(
        string $oauthUrl,
        string $merchId,
        string $clientSecret,
        string $cacertPath = ''
    ): array {
        $options = [
            CURLOPT_URL => $oauthUrl . '?merchId=' . rawurlencode($merchId),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . base64_encode($merchId . ':' . $clientSecret),
                'Content-Length: 0',
            ],
        ];

        if ($cacertPath !== '' && is_file($cacertPath)) {
            $options[CURLOPT_CAINFO] = $cacertPath;
        }

        $curl = curl_init();
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($curlError !== '') {
            return ['success' => false, 'error' => 'CURL Error: ' . $curlError];
        }

        if ($httpCode !== 200) {
            return ['success' => false, 'error' => 'HTTP Error: ' . $httpCode];
        }

        $data = json_decode((string)$response, true);

        if (!is_array($data)) {
            return ['success' => false, 'error' => 'Failed to parse JSON response'];
        }

        if (empty($data['access_token'])) {
            return ['success' => false, 'error' => 'Access token not found in response'];
        }

        return [
            'success' => true,
            'access_token' => $data['access_token'],
            'token_type' => $data['token_type'] ?? 'Bearer',
            'expires_in' => $data['expires_in'] ?? null,
        ];
    }
}
