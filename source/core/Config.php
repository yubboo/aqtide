<?php
declare(strict_types=1);

namespace AqTide\Core;

use RuntimeException;

/**
 * AqTide 配置读取器。
 *
 * 配置优先级：
 * 产品默认配置 < 当前站点 aq-config.php。
 */
final class Config
{
    /** @var array<string, mixed> */
    private array $items = [];

    public function __construct(private readonly string $root)
    {
        $this->load();
    }

    /**
     * 读取点分路径配置，例如 app.version。
     */
    public function get(string $key, mixed $default = null): mixed
    {
        // ===== 点分路径读取：开始 =====
        $value = $this->items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
        // ===== 点分路径读取：结束 =====
    }

    /**
     * 返回完整配置副本，仅供 Core 内部需要。
     *
     * Theme Runtime 不会得到该对象。
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * 加载官方配置与站点实例配置。
     */
    private function load(): void
    {
        // ===== 官方配置加载：开始 =====
        foreach ([
            'config/config_global.php',
            'config/config_cache.php',
            'config/config_security.php',
        ] as $relative) {
            $file = $this->root . '/' . $relative;
            if (!is_file($file)) {
                throw new RuntimeException('缺少 AqTide 核心配置文件：' . $relative);
            }

            $config = require $file;
            if (!is_array($config)) {
                throw new RuntimeException('AqTide 配置文件必须返回数组：' . $relative);
            }

            $this->items = $this->merge($this->items, $config);
        }
        // ===== 官方配置加载：结束 =====

        // ===== 站点实例配置加载：开始 =====
        $siteConfig = $this->root . '/aq-config.php';
        if (is_file($siteConfig)) {
            $config = require $siteConfig;
            if (!is_array($config)) {
                throw new RuntimeException('aq-config.php 必须返回数组。');
            }
            $this->items = $this->merge($this->items, $config);
        }
        // ===== 站点实例配置加载：结束 =====
    }

    /**
     * 递归合并配置，后加载项覆盖前项。
     *
     * @param array<string, mixed> $base
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (
                isset($base[$key]) &&
                is_array($base[$key]) &&
                is_array($value)
            ) {
                $base[$key] = $this->merge($base[$key], $value);
                continue;
            }
            $base[$key] = $value;
        }

        return $base;
    }
}
