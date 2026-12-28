<?php
declare(strict_types=1);

namespace App\Service\AtomPay;

use RuntimeException;

/**
 * AES-256-GCM encryption used by the OTSv2 ORDER_API.
 *
 * Wire format: base64(12-byte IV + ciphertext + 16-byte tag).
 */
class AtomGcmCryptoService
{
    private const METHOD = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;
    private const KEY_LENGTH = 32;

    /**
     * @param string $plainText Data to encrypt.
     * @param string $base64Key Base64 encoded 32-byte key.
     * @return string
     * @throws \RuntimeException When the key is invalid or encryption fails.
     */
    public function encrypt(string $plainText, string $base64Key): string
    {
        $key = $this->decodeKey($base64Key);
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $cipherText = openssl_encrypt($plainText, self::METHOD, $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($cipherText === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('AtomPay GCM encryption failed');
        }

        return base64_encode($iv . $cipherText . $tag);
    }

    /**
     * @param string $encData Base64 payload received from the gateway.
     * @param string $base64Key Base64 encoded 32-byte key.
     * @return string
     * @throws \RuntimeException When the data is malformed or fails authentication.
     */
    public function decrypt(string $encData, string $base64Key): string
    {
        $key = $this->decodeKey($base64Key);
        // Form decoding turns an unescaped "+" into a space, so spaces must not be trimmed.
        $data = (string)base64_decode(str_replace(' ', '+', trim($encData, "\t\r\n")));

        if (strlen($data) <= self::IV_LENGTH + self::TAG_LENGTH) {
            throw new RuntimeException('Invalid encrypted data length');
        }

        $iv = substr($data, 0, self::IV_LENGTH);
        $tag = substr($data, -self::TAG_LENGTH);
        $cipherText = substr($data, self::IV_LENGTH, -self::TAG_LENGTH);

        $plainText = openssl_decrypt($cipherText, self::METHOD, $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plainText === false) {
            throw new RuntimeException('AtomPay GCM decryption failed');
        }

        return $plainText;
    }

    /**
     * @param string $base64Key Base64 encoded key.
     * @return string Raw key bytes.
     * @throws \RuntimeException When the decoded key is not 32 bytes.
     */
    private function decodeKey(string $base64Key): string
    {
        $key = (string)base64_decode($base64Key);

        if (strlen($key) !== self::KEY_LENGTH) {
            throw new RuntimeException('Invalid key length: expected 32 bytes, got ' . strlen($key) . ' bytes');
        }

        return $key;
    }
}
