<?php
declare(strict_types=1);

namespace AqTide\Core;

use InvalidArgumentException;

/**
 * AqTide 公共静态资源 URL 生成器。
 */
final class Asset
{
    public function __construct(
        private readonly string $version,
        private readonly string $baseUrl = '/static'
    ) {
    }

    public function url(string $path): string
    {
        // ===== 资源路径校验：开始 =====
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if ($path === '' || str_contains($path, '..')) {
            throw new InvalidArgumentException('非法静态资源路径。');
        }
        // ===== 资源路径校验：结束 =====

        return rtrim($this->baseUrl, '/')
            . '/'
            . $path
            . '?v='
            . rawurlencode($this->version);
    }
}
