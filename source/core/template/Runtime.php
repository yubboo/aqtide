<?php
declare(strict_types=1);

namespace AqTide\Core\Template;

use AqTide\Core\Asset;
use AqTide\Core\Event;
use AqTide\Core\I18n;
use AqTide\Core\Routing\Router;
use AqTide\Core\Security\Csrf;
use AqTide\Core\Theme\Assets as ThemeAssets;

/**
 * AqTpl 运行时。
 *
 * 只向主题暴露经过白名单设计的能力，不暴露数据库、容器和站点密钥。
 */
final class Runtime
{
    private ?Template $template = null;

    public function __construct(
        private readonly I18n $i18n,
        private readonly Asset $asset,
        private readonly Router $router,
        private readonly Event $event,
        private readonly Csrf $csrf,
        private readonly ThemeAssets $themeAssets,
        private readonly string $activeTheme
    ) {
    }

    public function bindTemplate(Template $template): void
    {
        $this->template = $template;
    }

    /**
     * 读取安全 View Context 的点分路径。
     *
     * @param array<string, mixed> $context
     */
    public function value(array $context, string $path): mixed
    {
        // ==================== 开始：兼容安全数组路径 ====================
        // 支持 {$nav.url}、{$nav[url]}、{$nav['url']} 和 {$items[0]}，
        // 但不执行 PHP 表达式、不支持动态索引和对象方法调用。
        $path = preg_replace_callback(
            '/\[\s*(?:\'([^\']+)\'|"([^"]+)"|([A-Za-z_][A-Za-z0-9_]*|\d+))\s*\]/',
            static fn (array $match): string => '.' . ($match[1] ?? $match[2] ?? $match[3]),
            $path
        ) ?? $path;

        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*|\.\d+)*$/', $path) !== 1) {
            return null;
        }
        // ==================== 结束：兼容安全数组路径 ====================

        $value = $context;

        foreach (explode('.', $path) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
                continue;
            }

            if (is_object($value) && isset($value->{$segment})) {
                $value = $value->{$segment};
                continue;
            }

            return null;
        }

        return $value;
    }

    public function output(mixed $value, bool $safeRequested = false): string
    {
        // ===== HTML 安全输出：开始 =====
        if ($value instanceof SafeHtml) {
            return $value->value();
        }

        // |safe 只表示“允许可信 HTML 对象直出”，普通字符串仍然转义。
        unset($safeRequested);

        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            $value = $value ? '1' : '';
        }

        if (!is_scalar($value) && !$value instanceof \Stringable) {
            return '';
        }

        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        // ===== HTML 安全输出：结束 =====
    }

    /**
     * @param array<string, mixed> $context
     */
    public function view(string $logical, array $context): SafeHtml
    {
        if ($this->template === null) {
            throw new \RuntimeException('AqTpl Runtime 尚未绑定 Template。');
        }

        return new SafeHtml($this->template->render($logical, $context));
    }

    public function text(string $key): string
    {
        return $this->i18n->text($key);
    }

    public function asset(string $path): string
    {
        return $this->asset->url($path);
    }

    public function themeCss(string $bundle): string
    {
        return $this->themeAssets->url('css', $bundle, $this->activeTheme);
    }

    public function themeJs(string $bundle): string
    {
        return $this->themeAssets->url('js', $bundle, $this->activeTheme);
    }

    public function themeStatic(string $path): string
    {
        [$type, $relative] = array_pad(explode('/', trim($path, '/'), 2), 2, '');

        return $this->themeAssets->staticUrl($type, $relative, $this->activeTheme);
    }

    public function route(string $name): string
    {
        return $this->router->url($name);
    }

    public function hook(string $name): SafeHtml
    {
        return new SafeHtml($this->event->renderHook($name));
    }

    /**
     * 渲染 AqDIY Area。
     *
     * 0.1.0 先通过独立 Area Hook 保留稳定扩展点，后续 AqDIY 会在此接入
     * AqUnit Document 与数据库保存的页面布局。
     */
    public function area(string $name): SafeHtml
    {
        return new SafeHtml($this->event->renderHook('area.' . $name));
    }

    public function csrf(): SafeHtml
    {
        return $this->csrf->field();
    }

    /**
     * 将可遍历值转换为数组，供 AqTpl each 使用。
     *
     * @return array<mixed>
     */
    public function iterable(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if ($value instanceof \Traversable) {
            return iterator_to_array($value);
        }

        return [];
    }
}
