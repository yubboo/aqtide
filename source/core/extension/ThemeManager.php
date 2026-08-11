<?php
declare(strict_types=1);

namespace AqTide\Core\Extension;

use RuntimeException;

/**
 * AqTide 主题 Manifest 管理器。
 */
final class ThemeManager
{
    public function __construct(private readonly string $root)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function manifest(string $theme): array
    {
        $file = $this->root . '/extensions/themes/' . $theme . '/manifest.json';
        if (!is_file($file)) {
            throw new RuntimeException('主题不存在：' . $theme);
        }

        $data = json_decode((string) file_get_contents($file), true);
        if (!is_array($data)) {
            throw new RuntimeException('主题 manifest.json 无效：' . $theme);
        }

        return $data;
    }
}
