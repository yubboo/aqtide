<?php
declare(strict_types=1);

namespace AqTide\Core\Theme;

use AqTide\Core\Extension\ThemeManager;
use AqTide\Core\Http\Response;
use RuntimeException;

/**
 * AqTide 主题 CSS / JavaScript 编译资源服务。
 *
 * 主要职责：
 * - 按父主题到子主题顺序合并主题资源。
 * - 将可重建编译结果写入 storage/cache/theme/css/ 与 storage/cache/theme/js/。
 * - 通过受控 HTTP 响应输出主题资源，不把主题源文件放进 public/static/。
 *
 * 关联文件：
 * - /source/core/extension/ThemeManager.php
 * - /source/core/template/Runtime.php
 * - /source/app/site/Site.php
 */
final class Assets
{
    /** @var array<string, string> */
    private const CONTENT_TYPES = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
    ];

    /** @var array<string, string> */
    private const STATIC_CONTENT_TYPES = [
        'avif' => 'image/avif',
        'eot' => 'application/vnd.ms-fontobject',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'jpeg' => 'image/jpeg',
        'jpg' => 'image/jpeg',
        'otf' => 'font/otf',
        'png' => 'image/png',
        'svg' => 'image/svg+xml',
        'ttf' => 'font/ttf',
        'webp' => 'image/webp',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
    ];

    public function __construct(
        private readonly ThemeManager $themes,
        private readonly string $cacheRoot,
        private readonly string $appVersion,
        private readonly bool $development = false,
        private readonly string $baseUrl = '/__aqtide/theme'
    ) {
    }

    public function url(string $type, string $bundle, string $theme): string
    {
        $compiled = $this->compile($type, $bundle, $theme);

        return rtrim($this->baseUrl, '/')
            . '/' . rawurlencode($theme)
            . '/' . rawurlencode($type)
            . '/' . rawurlencode($bundle) . '.' . rawurlencode($type)
            . '?v=' . rawurlencode($compiled['revision']);
    }

    public function staticUrl(string $type, string $path, string $theme): string
    {
        $path = $this->normalizeStaticPath($type, $path);
        $segments = array_map(
            static fn (string $segment): string => rawurlencode($segment),
            explode('/', $path)
        );

        return rtrim($this->baseUrl, '/')
            . '/' . rawurlencode($theme)
            . '/static/' . rawurlencode($type)
            . '/' . implode('/', $segments);
    }

    public function response(string $type, string $bundle, string $theme): Response
    {
        $compiled = $this->compile($type, $bundle, $theme);
        $content = (string) file_get_contents($compiled['path']);

        return Response::text($content, 200, self::CONTENT_TYPES[$type])
            ->withHeaders([
                'Cache-Control' => 'public, max-age=31536000, immutable',
                'X-Content-Type-Options' => 'nosniff',
                'ETag' => '"' . $compiled['revision'] . '"',
            ]);
    }

    public function staticResponse(string $type, string $path, string $theme): Response
    {
        $path = $this->normalizeStaticPath($type, $path);
        $file = $this->themes->staticPath($theme, $type, $path);
        $extension = strtolower((string) pathinfo($file ?? $path, PATHINFO_EXTENSION));
        if ($file === null || !isset(self::STATIC_CONTENT_TYPES[$extension])) {
            return Response::text('', 404);
        }

        $content = (string) file_get_contents($file);
        $revision = hash('sha256', $content);

        return Response::text($content, 200, self::STATIC_CONTENT_TYPES[$extension])
            ->withHeaders([
                'Cache-Control' => 'public, max-age=31536000, immutable',
                'X-Content-Type-Options' => 'nosniff',
                'ETag' => '"' . $revision . '"',
            ]);
    }

    /**
     * @return array{path:string,revision:string}
     */
    private function compile(string $type, string $bundle, string $theme): array
    {
        $this->assertType($type);
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $bundle) !== 1) {
            throw new RuntimeException('非法主题资源名称：' . $bundle);
        }
        $chain = $this->themes->chain($theme);
        $directory = $this->cacheRoot . '/' . $type . '/' . $theme;
        $path = $directory . '/' . $bundle . '.' . $type;
        $meta = $path . '.meta.php';

        if (!$this->development && is_file($path) && is_file($meta)) {
            $metadata = require $meta;
            if (
                is_array($metadata)
                && ($metadata['app'] ?? null) === $this->appVersion
                && is_string($metadata['revision'] ?? null)
            ) {
                return ['path' => $path, 'revision' => $metadata['revision']];
            }
        }

        $sources = [];
        foreach (array_reverse($chain) as $chainTheme) {
            foreach ($this->themes->resourceSources($chainTheme, $type, $bundle) as $source) {
                $sources[] = $source;
            }
        }

        if ($sources === []) {
            throw new RuntimeException('主题资源不存在：' . $type . '/' . $bundle);
        }

        if ($this->development && is_file($path) && is_file($meta)) {
            $metadata = require $meta;
            if (is_array($metadata) && $this->dependenciesValid($metadata['dependencies'] ?? [])) {
                return ['path' => $path, 'revision' => (string) ($metadata['revision'] ?? '')];
            }
        }

        $parts = [];
        $dependencies = [];
        if ($type === 'css' && $bundle === 'common') {
            $parts[] = $this->designVariables($chain);
        }
        foreach ($sources as $source) {
            $contents = (string) file_get_contents($source);
            $parts[] = '/* AqTide Theme Source: ' . basename($source) . " */\n" . $contents;
            $dependencies[$source] = (int) @filemtime($source);
        }

        $compiled = implode("\n\n", $parts) . "\n";
        $revision = hash('sha256', $theme . '|' . $type . '|' . $bundle . '|' . $this->appVersion . '|' . $compiled);
        $this->write($directory, $path, $meta, $compiled, [
            'app' => $this->appVersion,
            'revision' => $revision,
            'dependencies' => $dependencies,
        ]);

        return ['path' => $path, 'revision' => $revision];
    }

    /**
     * 将主题描述中的设计值编译成稳定语义变量，避免 JSON 与 CSS 各维护一套值。
     *
     * @param list<string> $chain
     */
    private function designVariables(array $chain): string
    {
        $design = [];
        foreach (array_reverse($chain) as $theme) {
            $descriptor = $this->themes->descriptor($theme);
            $candidate = $descriptor['design'] ?? [];
            if (is_array($candidate)) {
                $design = $this->merge($design, $candidate);
            }
        }

        $mapping = [
            'layout.contentWidth' => '--aq-layout-content-width',
            'layout.readingWidth' => '--aq-layout-reading-width',
            'colors.primary' => '--aq-color-primary',
            'colors.background' => '--aq-color-bg',
            'colors.surface' => '--aq-color-surface',
            'colors.text' => '--aq-color-text',
            'typography.baseSize' => '--aq-font-base-size',
            'typography.lineHeight' => '--aq-line-height',
            'spacing.small' => '--aq-space-small',
            'spacing.medium' => '--aq-space-medium',
            'spacing.large' => '--aq-space-large',
            'radius.small' => '--aq-radius-small',
            'radius.medium' => '--aq-radius-medium',
            'radius.large' => '--aq-radius-large',
        ];

        $lines = [
            '/* AqTide generated design variables; source: default_*.json */',
            ':root {',
        ];
        foreach ($mapping as $path => $variable) {
            $value = $this->nestedValue($design, $path);
            if (!is_scalar($value) || preg_match('/^[#A-Za-z0-9 .(),%+\/-]+$/', (string) $value) !== 1) {
                continue;
            }
            $lines[] = '    ' . $variable . ': ' . $value . ';';
        }
        $lines[] = '}' . PHP_EOL;

        return implode(PHP_EOL, $lines);
    }

    /** @param array<string, mixed> $base @param array<string, mixed> $override */
    private function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (isset($base[$key]) && is_array($base[$key]) && is_array($value)) {
                $base[$key] = $this->merge($base[$key], $value);
                continue;
            }
            $base[$key] = $value;
        }

        return $base;
    }

    private function nestedValue(array $values, string $path): mixed
    {
        $value = $values;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * @param mixed $dependencies
     */
    private function dependenciesValid(mixed $dependencies): bool
    {
        if (!is_array($dependencies)) {
            return false;
        }

        foreach ($dependencies as $file => $mtime) {
            if (!is_string($file) || !is_file($file) || (int) @filemtime($file) !== (int) $mtime) {
                return false;
            }
        }

        return true;
    }

    /** @param array{revision:string,dependencies:array<string,int>} $metadata */
    private function write(
        string $directory,
        string $path,
        string $meta,
        string $compiled,
        array $metadata
    ): void {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建主题资源缓存目录：' . $directory);
        }

        $temporary = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($temporary, $compiled, LOCK_EX) === false || !rename($temporary, $path)) {
            @unlink($temporary);
            throw new RuntimeException('主题资源缓存写入失败：' . $path);
        }

        $metadataCode = '<?php' . PHP_EOL
            . 'declare(strict_types=1);' . PHP_EOL
            . 'return ' . var_export($metadata, true) . ';' . PHP_EOL;
        if (file_put_contents($meta, $metadataCode, LOCK_EX) === false) {
            throw new RuntimeException('主题资源缓存元数据写入失败：' . $meta);
        }
    }

    private function assertType(string $type): void
    {
        if (!isset(self::CONTENT_TYPES[$type])) {
            throw new RuntimeException('不支持的主题资源类型：' . $type);
        }
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $type) !== 1) {
            throw new RuntimeException('非法主题资源类型：' . $type);
        }
    }

    private function normalizeStaticPath(string $type, string $path): string
    {
        if (!in_array($type, ['images', 'fonts'], true)) {
            throw new RuntimeException('Unsupported theme static asset type: ' . $type);
        }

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
