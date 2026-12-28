<?php
declare(strict_types=1);

namespace App\Service\AtomPay;

use RuntimeException;

/**
 * Decrypts and normalises the gateway callback posted to the return URL.
 */
class AtomResponseService
{
    private AtomGcmCryptoService $crypto;

    /**
     * @param \App\Service\AtomPay\AtomGcmCryptoService $crypto Payload decryption.
     */
    public function __construct(AtomGcmCryptoService $crypto)
    {
        $this->crypto = $crypto;
    }

    /**
     * @param string $encData `encData` field of the callback.
     * @param string $respEncKey Response decryption key.
     * @return array `success`, `statusCode`, `merchTxnId`, `merchTxnDate`, `bankTxnId`, `amount`, `raw`.
     * @throws \RuntimeException When the data cannot be decrypted or parsed.
     */
    public function process(string $encData, string $respEncKey): array
    {
        $data = json_decode($this->crypto->decrypt($encData, $respEncKey), true);

        if (!is_array($data)) {
            throw new RuntimeException('Failed to parse decrypted AtomPay response');
        }

        $instrument = $data['payInstrument'] ?? [];
        $statusCode = $instrument['responseDetails']['statusCode']
            ?? $instrument['responseDetails']['txnStatusCode']
            ?? null;

        return [
            'success' => $statusCode === 'OTS0000',
            'statusCode' => $statusCode,
            'merchTxnId' => $instrument['merchDetails']['merchTxnId'] ?? null,
            'merchTxnDate' => $instrument['merchDetails']['merchTxnDate'] ?? null,
            'bankTxnId' => $instrument['payModeSpecificData']['bankDetails']['bankTxnId'] ?? null,
            'amount' => $instrument['payDetails']['amount'] ?? null,
            'raw' => $data,
        ];
    }
}
