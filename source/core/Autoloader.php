<?php
declare(strict_types=1);

namespace AqTide\Core;

/**
 * AqTide 自研自动加载器。
 *
 * 设计目标：
 * 1. AqTide 自身源码不依赖 Composer 才能启动；
 * 2. 命名空间与物理目录保持可预测映射；
 * 3. 后续生产构建可无缝接入 ClassMap。
 */
final class Autoloader
{
    /** @var array<string, string> 命名空间前缀到目录的映射。 */
    private static array $prefixes = [];

    /**
     * 注册 AqTide 默认命名空间。
     */
    public static function register(string $root): void
    {
        // ===== AqTide 默认命名空间：开始 =====
        self::$prefixes = [
            'AqTide\\Core\\' => $root . '/source/core/',
            'AqTide\\App\\' => $root . '/source/app/',
            'AqTide\\Modules\\' => $root . '/modules/',
        ];

        spl_autoload_register([self::class, 'autoload'], true, true);
        // ===== AqTide 默认命名空间：结束 =====
    }

    /**
     * 根据命名空间加载类文件。
     */
    public static function autoload(string $class): void
    {
        // ===== 类路径解析：开始 =====
        foreach (self::$prefixes as $prefix => $baseDirectory) {
            if (!str_starts_with($class, $prefix)) {
                continue;
            }

            $relative = substr($class, strlen($prefix));
            $parts = explode('\\', $relative);
            $classFile = array_pop($parts) . '.php';
            $directories = array_map(
                static fn (string $part): string => strtolower($part),
                $parts
            );

            $file = rtrim($baseDirectory, '/');
            if ($directories !== []) {
                $file .= '/' . implode('/', $directories);
            }
            $file .= '/' . $classFile;

            if (is_file($file)) {
                require $file;
                return;
            }

            // ==================== 开始：Module src 目录回退 ====================
            // 官方 Module 的入口 Module.php 位于模块根目录，业务类集中在模块 src/。
            // 例如 AqTide\Modules\User\UserService 应解析到 modules/user/src/UserService.php。
            if ($prefix === 'AqTide\\Modules\\') {
                $relativeParts = explode('\\', $relative);
                $module = strtolower((string) array_shift($relativeParts));
                $sourceClass = array_pop($relativeParts);
                if ($module !== '' && is_string($sourceClass) && $sourceClass !== '') {
                    $sourceDirectories = array_map(
                        static fn (string $part): string => strtolower($part),
                        $relativeParts
                    );
                    $sourceFile = rtrim($baseDirectory, '/') . '/' . $module . '/src';
                    if ($sourceDirectories !== []) {
                        $sourceFile .= '/' . implode('/', $sourceDirectories);
                    }
                    $sourceFile .= '/' . $sourceClass . '.php';

                    if (is_file($sourceFile)) {
                        require $sourceFile;
                    }
                }
            }
            // ==================== 结束：Module src 目录回退 ====================

            return;
        }
        // ===== 类路径解析：结束 =====
    }
}
