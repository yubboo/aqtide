<?php
declare(strict_types=1);

namespace AqTide\Core;

use RuntimeException;

/**
 * AqTide PHP Array 国际化加载器。
 *
 * 官方语言源只有 source/i18n 一套；JSON 仅作为前端派生缓存。
 */
final class I18n
{
    /** @var array<string, array<string, mixed>> */
    private array $loaded = [];

    public function __construct(
        private readonly string $root,
        private string $locale = 'zh-CN',
        private readonly string $fallback = 'en-US'
    ) {
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        if (preg_match('/^[a-z]{2,3}-[A-Z]{2}$/', $locale) !== 1) {
            throw new RuntimeException('Locale 格式无效：' . $locale);
        }

        $this->locale = $locale;
    }

    /**
     * 读取国际化文本。
     */
    public function text(string $key, ?string $default = null): string
    {
        // ===== 当前语言读取：开始 =====
        $value = $this->resolve($this->locale, $key);
        if (is_string($value)) {
            return $value;
        }
        // ===== 当前语言读取：结束 =====

        // ===== 回退语言读取：开始 =====
        if ($this->fallback !== $this->locale) {
            $value = $this->resolve($this->fallback, $key);
            if (is_string($value)) {
                return $value;
            }
        }
        // ===== 回退语言读取：结束 =====

        return $default ?? $key;
    }

    private function resolve(string $locale, string $key): mixed
    {
        $segments = explode('.', $key);
        if (count($segments) < 2) {
            return null;
        }

        $first = array_shift($segments);
        $localeRoot = $this->root . '/source/i18n/' . $locale;

        // ===== 根语言文件解析：开始 =====
        $rootDomains = [
            'core', 'error', 'message', 'js',
            'security', 'validation', 'datetime',
        ];
        if (in_array($first, $rootDomains, true)) {
            $file = $localeRoot . '/lang_' . $first . '.php';

            return $this->arrayValue($this->load($file), $segments);
        }
        // ===== 根语言文件解析：结束 =====

        // ===== 领域语言文件解析：开始 =====
        $domainDirectory = $localeRoot . '/' . $first;
        if (!is_dir($domainDirectory)) {
            return null;
        }

        if (count($segments) === 1) {
            $fileName = $first;
        } else {
            $fileName = (string) array_shift($segments);
        }

        $file = $domainDirectory . '/lang_' . $fileName . '.php';

        return $this->arrayValue($this->load($file), $segments);
        // ===== 领域语言文件解析：结束 =====
    }

    /**
     * @return array<string, mixed>
     */
    private function load(string $file): array
    {
        if (isset($this->loaded[$file])) {
            return $this->loaded[$file];
        }

        if (!is_file($file)) {
            return [];
        }

        $data = require $file;
        if (!is_array($data)) {
            throw new RuntimeException('i18n 文件必须返回数组：' . $file);
        }

        return $this->loaded[$file] = $data;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $segments
     */
    private function arrayValue(array $data, array $segments): mixed
    {
        $value = $data;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
