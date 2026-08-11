<?php
declare(strict_types=1);

namespace AqTide\Core\Unit;

/**
 * AqTide Preset 读取器。
 *
 * Preset 与 AqDIY 后续统一使用 AqUnit Document JSON 数据模型。
 */
final class PresetManager
{
    public function __construct(private readonly string $themeRoot)
    {
    }

    /** @return array<string, mixed>|null */
    public function load(string $name): ?array
    {
        if (preg_match('#^[A-Za-z0-9_/-]+$#', $name) !== 1 || str_contains($name, '..')) {
            return null;
        }

        $file = rtrim($this->themeRoot, '/') . '/presets/' . $name . '.json';
        if (!is_file($file)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? $data : null;
    }
}
