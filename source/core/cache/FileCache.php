<?php
declare(strict_types=1);

namespace AqTide\Core\Cache;

use RuntimeException;

/**
 * AqTide 文件缓存。
 */
final class FileCache implements Cache
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->file($key);
        if (!is_file($file)) {
            return $default;
        }

        $payload = @unserialize((string) file_get_contents($file), ['allowed_classes' => false]);
        if (!is_array($payload) || !isset($payload['expires'])) {
            return $default;
        }

        if ($payload['expires'] !== 0 && $payload['expires'] < time()) {
            @unlink($file);
            return $default;
        }

        return $payload['value'] ?? $default;
    }

    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        $payload = serialize([
            'expires' => $ttl > 0 ? time() + $ttl : 0,
            'value' => $value,
        ]);

        return file_put_contents($this->file($key), $payload, LOCK_EX) !== false;
    }

    public function delete(string $key): bool
    {
        $file = $this->file($key);

        return !is_file($file) || @unlink($file);
    }

    public function increment(string $key, int $amount = 1, int $ttl = 0): int
    {
        // ==================== 开始：文件缓存原子计数 ====================
        $file = $this->file($key);
        $handle = @fopen($file, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('无法打开缓存计数文件。');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('无法锁定缓存计数文件。');
            }

            rewind($handle);
            $raw = stream_get_contents($handle);
            $payload = is_string($raw) && $raw !== ''
                ? @unserialize($raw, ['allowed_classes' => false])
                : null;

            $now = time();
            $expired = !is_array($payload)
                || !isset($payload['expires'])
                || ((int) $payload['expires'] !== 0 && (int) $payload['expires'] < $now);

            $current = !$expired && is_numeric($payload['value'] ?? null)
                ? (int) $payload['value']
                : 0;
            $value = $current + $amount;

            $expires = $expired
                ? ($ttl > 0 ? $now + $ttl : 0)
                : (int) ($payload['expires'] ?? 0);

            $next = serialize([
                'expires' => $expires,
                'value' => $value,
            ]);

            ftruncate($handle, 0);
            rewind($handle);
            if (fwrite($handle, $next) === false) {
                throw new RuntimeException('无法写入缓存计数文件。');
            }
            fflush($handle);
            flock($handle, LOCK_UN);

            return $value;
        } finally {
            fclose($handle);
        }
        // ==================== 结束：文件缓存原子计数 ====================
    }

    private function file(string $key): string
    {
        return rtrim($this->directory, '/')
            . '/'
            . hash('sha256', $key)
            . '.cache';
    }
}
