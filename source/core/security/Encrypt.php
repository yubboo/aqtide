<?php
declare(strict_types=1);

namespace AqTide\Core\Security;

use RuntimeException;

/**
 * AqTide 对称加密辅助类。
 */
final class Encrypt
{
    public function __construct(private readonly string $key)
    {
    }

    public function encrypt(string $plaintext): string
    {
        if (!function_exists('sodium_crypto_secretbox')) {
            throw new RuntimeException('当前 PHP 环境缺少 Sodium 加密能力。');
        }

        $key = sodium_crypto_generichash($this->key, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($plaintext, $nonce, $key);

        return base64_encode($nonce . $cipher);
    }

    public function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('加密数据格式无效。');
        }

        $key = sodium_crypto_generichash($this->key, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plaintext = sodium_crypto_secretbox_open($cipher, $nonce, $key);

        if ($plaintext === false) {
            throw new RuntimeException('数据解密失败。');
        }

        return $plaintext;
    }
}
