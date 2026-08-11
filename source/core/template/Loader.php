<?php
declare(strict_types=1);

namespace AqTide\Core\Template;

use RuntimeException;

/**
 * AqTpl View 查找器。
 *
 * 查找顺序：当前主题 → Parent Theme → default。
 */
final class Loader
{
    public function __construct(
        private readonly string $root,
        private readonly string $activeTheme = 'default'
    ) {
    }

    /**
     * 解析 AqTpl 逻辑 View 路径为真实文件。
     */
    public function resolve(string $logical): string
    {
        // ===== View 路径安全校验：开始 =====
        $logical = trim(str_replace('\\', '/', $logical), '/');
        if (
            $logical === ''
            || str_contains($logical, '..')
            || preg_match('#^[A-Za-z0-9_/-]+$#', $logical) !== 1
        ) {
            throw new RuntimeException('非法 AqTpl View 路径：' . $logical);
        }
        // ===== View 路径安全校验：结束 =====

        foreach ($this->themeChain() as $theme) {
            $file = $this->themePath($theme, $logical);
            if (is_file($file)) {
                return $file;
            }
        }

        throw new RuntimeException('找不到 AqTpl View：' . $logical);
    }

    /**
     * @return list<string>
     */
    public function themeChain(): array
    {
        $chain = [];
        $theme = $this->activeTheme;
        $visited = [];

        // ===== Parent Theme 链解析：开始 =====
        while ($theme !== '' && !isset($visited[$theme])) {
            $visited[$theme] = true;
            $chain[] = $theme;

            $manifest = $this->manifest($theme);
            $parent = $manifest['parent'] ?? null;
            $theme = is_string($parent) ? $parent : '';
        }
        // ===== Parent Theme 链解析：结束 =====

        if (!in_array('default', $chain, true)) {
            $chain[] = 'default';
        }

        return $chain;
    }

    /**
     * @return array<string, mixed>
     */
    public function manifest(string $theme): array
    {
        $file = $this->root . '/extensions/themes/' . $theme . '/manifest.json';
        if (!is_file($file)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($file), true);
        if (!is_array($data)) {
            throw new RuntimeException('主题 manifest.json 格式无效：' . $theme);
        }

        return $data;
    }

    public function activeTheme(): string
    {
        return $this->activeTheme;
    }

    private function themePath(string $theme, string $logical): string
    {
        $themeRoot = $this->root . '/extensions/themes/' . $theme;

        if (str_starts_with($logical, 'fragments/')) {
            return $themeRoot . '/' . $logical . '.php';
        }

        if (str_starts_with($logical, 'units/')) {
            return $themeRoot . '/' . $logical . '.php';
        }

        return $themeRoot . '/views/' . $logical . '.php';
    }
}
