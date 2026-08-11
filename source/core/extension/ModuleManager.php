<?php
declare(strict_types=1);

namespace AqTide\Core\Extension;

use AqTide\Core\Application;
use RuntimeException;

/**
 * AqTide 官方模块发现与启动管理器。
 */
final class ModuleManager
{
    /** @var list<array<string, mixed>> */
    private array $modules = [];

    public function __construct(private readonly string $root)
    {
    }

    public function boot(Application $app): void
    {
        // ===== 官方模块发现：开始 =====
        foreach (glob($this->root . '/modules/*/Module.php') ?: [] as $file) {
            $folder = basename(dirname($file));
            $classSegment = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $folder)));
            $class = 'AqTide\\Modules\\' . $classSegment . '\\Module';

            if (!class_exists($class)) {
                throw new RuntimeException('模块入口类不存在：' . $class);
            }

            if (!is_subclass_of($class, Module::class)) {
                throw new RuntimeException('模块未实现 AqTide Module 契约：' . $class);
            }

            /** @var class-string<Module> $class */
            $this->modules[] = $class::info();
            $class::boot($app);
        }
        // ===== 官方模块发现：结束 =====
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return $this->modules;
    }
}
