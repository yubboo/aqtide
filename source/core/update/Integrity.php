<?php
declare(strict_types=1);

namespace AqTide\Core\Update;

/**
 * AqTide 更新包完整性校验器。
 */
final class Integrity
{
    public function sha256(string $file): string
    {
        $hash = hash_file('sha256', $file);
        if ($hash === false) {
            throw new \RuntimeException('无法计算文件 SHA-256。');
        }

        return $hash;
    }

    public function verify(string $file, string $expected): bool
    {
        return hash_equals(strtolower($expected), strtolower($this->sha256($file)));
    }
}
