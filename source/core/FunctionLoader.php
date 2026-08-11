<?php
declare(strict_types=1);

namespace AqTide\Core;

use RuntimeException;

/**
 * AqTide 公共函数按需加载器。
 */
final class FunctionLoader
{
    /** @var array<string, bool> */
    private array $loaded = [];

    public function __construct(private readonly string $root)
    {
    }

    public function load(string $name): void
    {
        if (isset($this->loaded[$name])) {
            return;
        }

        if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
            throw new RuntimeException('非法公共函数组名称。');
        }

        // ===== 公共函数文件加载：开始 =====
        $file = $this->root . '/source/function/function_' . strtolower($name) . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('公共函数组不存在：' . $name);
        }

        require_once $file;
        $this->loaded[$name] = true;
        // ===== 公共函数文件加载：结束 =====
    }
}
