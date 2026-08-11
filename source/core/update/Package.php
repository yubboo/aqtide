<?php
declare(strict_types=1);

namespace AqTide\Core\Update;

/**
 * AqTide 更新包值对象。
 */
final class Package
{
    public function __construct(
        public readonly string $file,
        public readonly string $version,
        public readonly string $sha256
    ) {
    }
}
