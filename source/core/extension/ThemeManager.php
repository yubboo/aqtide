<?php
declare(strict_types=1);

namespace AqTide\Core\Extension;

use RuntimeException;

/**
 * AqTide 主题描述、继承和资源路径管理器。
 *
 * 主要职责：
 * - 读取 `default_*.json` 主题描述文件。
 * - 解析当前主题到默认主题的父主题链。
 * - 为主题根目录模板和主题资源提供受控的物理路径。
 *
 * 关联文件：
 * - /source/core/template/Loader.php
 * - /source/core/theme/Assets.php
 * - /extensions/themes/default/default_aqtide.json
 */
final class ThemeManager
{
    /** @var array<string, array<string, mixed>> */
    private array $descriptors = [];

    /** @var array<string, list<string>> */
    private array $chains = [];

    public function __construct(private readonly string $root)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function descriptor(string $theme): array
    {
        if (isset($this->descriptors[$theme])) {
            return $this->descriptors[$theme];
        }

        $directory = $this->themeRoot($theme);
        $files = glob($directory . '/default_*.json') ?: [];
        if (count($files) !== 1) {
            throw new RuntimeException(
                '主题必须且只能有一个 default_*.json 描述文件：' . $theme
            );
        }

        $file = $files[0];
        if (!is_file($file)) {
            throw new RuntimeException('主题不存在：' . $theme);
        }

        $data = json_decode((string) file_get_contents($file), true);
        if (!is_array($data)) {
            throw new RuntimeException('主题描述文件无效：' . $theme);
        }

        if ((string) ($data['id'] ?? '') !== $theme) {
            throw new RuntimeException('主题描述文件 ID 与目录不一致：' . $theme);
        }

        $this->descriptors[$theme] = $data;

        return $data;
    }

    /**
     * @return list<string>
     */
    public function chain(string $activeTheme): array
    {
        $theme = $this->validateTheme($activeTheme);
        if (isset($this->chains[$theme])) {
            return $this->chains[$theme];
        }

        $startingTheme = $theme;

        $chain = [];
        $visited = [];

        // ==================== 开始：父主题链解析 ====================
        while ($theme !== '' && !isset($visited[$theme])) {
            $visited[$theme] = true;
            $chain[] = $theme;

            $descriptor = $this->descriptor($theme);
            $parent = $descriptor['parent'] ?? null;
            $theme = is_string($parent) ? $this->validateTheme($parent, true) : '';
        }
        // ==================== 结束：父主题链解析 ====================

        if ($theme !== '' && isset($visited[$theme])) {
            throw new RuntimeException('主题继承存在循环：' . $theme);
        }

        if (!in_array('default', $chain, true)) {
            $chain[] = 'default';
        }

        $this->chains[$startingTheme] = $chain;

        return $chain;
    }

    public function themeRoot(string $theme): string
    {
        return $this->root . '/extensions/themes/' . $this->validateTheme($theme);
    }

    public function templatePath(string $theme, string $logical): string
    {
        $logical = $this->validateLogical($logical);
        return $this->themeRoot($theme) . '/' . $logical . '.php';
    }

    public function unitPath(string $theme, string $logical): string
    {
        $logical = $this->validateLogical($logical);
        return $this->themeRoot($theme) . '/' . $logical . '.php';
    }

    /**
     * @return list<string>
     */
    public function resourceSources(string $theme, string $type, string $bundle): array
    {
        if (!in_array($type, ['css', 'js'], true)) {
            throw new RuntimeException('不支持的主题资源类型：' . $type);
        }

        $bundle = $this->validateBundle($bundle);
        $directory = $this->themeRoot($theme) . '/static/' . $type . '/' . $bundle;
        if (!is_dir($directory)) {
            return [];
        }

        $files = [];
        foreach (glob($directory . '/*.' . $type) ?: [] as $file) {
            if (is_file($file)) {
                $files[] = $file;
            }
        }
        sort($files, SORT_STRING);

        return $files;
    }

    /**
     * Resolve one inherited theme image or font without exposing the theme root.
     */
    public function staticPath(string $theme, string $type, string $path): ?string
    {
        $type = $this->validateStaticType($type);
        $path = $this->validateStaticPath($path);

        foreach ($this->chain($theme) as $chainTheme) {
            $directory = $this->themeRoot($chainTheme) . '/static/' . $type;
            $realDirectory = realpath($directory);
            if ($realDirectory === false) {
                continue;
            }

            $candidate = $directory . '/' . $path;
            $realCandidate = realpath($candidate);
            if (
                $realCandidate !== false
                && is_file($realCandidate)
                && str_starts_with($realCandidate, rtrim($realDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
            ) {
                return $realCandidate;
            }
        }

        return null;
    }

    private function validateTheme(string $theme, bool $allowEmpty = false): string
    {
        if ($allowEmpty && $theme === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/', $theme) !== 1) {
            throw new RuntimeException('非法主题 ID：' . $theme);
        }

        return $theme;
    }

    private function validateLogical(string $logical): string
    {
        $logical = trim(str_replace('\\', '/', $logical), '/');
        if (
            $logical === ''
            || str_contains($logical, '..')
            || preg_match('#^[A-Za-z0-9_/-]+$#', $logical) !== 1
        ) {
            throw new RuntimeException('非法主题模板路径：' . $logical);
        }

        return $logical;
    }

    private function validateBundle(string $bundle): string
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $bundle) !== 1) {
            throw new RuntimeException('非法主题资源名称：' . $bundle);
        }

        return $bundle;
    }

    private function validateStaticType(string $type): string
    {
        if (!in_array($type, ['images', 'fonts'], true)) {
            throw new RuntimeException('Unsupported theme static asset type: ' . $type);
        }

        return $type;
    }

    private function validateStaticPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        if (
            $path === ''
            || str_contains($path, '..')
            || preg_match('#^[A-Za-z0-9_./-]+$#', $path) !== 1
        ) {
            throw new RuntimeException('Invalid theme static asset path: ' . $path);
        }

        return $path;
    }
}
