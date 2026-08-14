<?php
declare(strict_types=1);

namespace AqTide\Core\Template;

use AqTide\Core\Extension\ThemeManager;
use RuntimeException;

/**
 * AqTpl View 查找器。
 *
 * 查找顺序：当前主题根目录模板 → Parent Theme 根目录模板 → 默认主题根目录模板。
 */
final class Loader
{
    public function __construct(
        private readonly string $root,
        private readonly string $activeTheme = 'default',
        ?ThemeManager $themes = null
    ) {
        $this->themes = $themes ?? new ThemeManager($root);
    }

    private readonly ThemeManager $themes;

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

        // ==================== 开始：主题模板链查找 ====================
        foreach ($this->themeChain() as $theme) {
            $file = str_starts_with($logical, 'units/')
                ? $this->themes->unitPath($theme, $logical)
                : $this->themes->templatePath($theme, $logical);
            if (is_file($file)) {
                return $file;
            }
        }
        // ==================== 结束：主题模板链查找 ====================

        throw new RuntimeException('主题模板链中找不到 AqTpl View：' . $logical);
    }

    /**
     * @return list<string>
     */
    public function themeChain(): array
    {
        return $this->themes->chain($this->activeTheme);
    }

    public function activeTheme(): string
    {
        return $this->activeTheme;
    }

}
