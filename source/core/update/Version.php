<?php
declare(strict_types=1);

namespace AqTide\Core\Update;

/**
 * AqTide 版本号规则。
 */
final class Version
{
    public static function valid(string $version): bool
    {
        return preg_match('/^\d+\.\d+\.\d+$/', $version) === 1;
    }

    /**
     * 项目版本约定：
     * 0.1.0 ~ 0.1.100，随后进入 0.2.0。
     */
    public static function next(string $version): string
    {
        if (!self::valid($version)) {
            throw new \InvalidArgumentException('非法 AqTide 版本号。');
        }

        [$major, $minor, $patch] = array_map('intval', explode('.', $version));
        if ($patch >= 100) {
            return $major . '.' . ($minor + 1) . '.0';
        }

        return $major . '.' . $minor . '.' . ($patch + 1);
    }
}
