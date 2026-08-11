<?php
declare(strict_types=1);

namespace AqTide\Core;

use RuntimeException;

/**
 * AqTide 基础文件系统工具。
 */
final class Filesystem
{
    /**
     * 原子写入文件，避免写入中途造成半文件状态。
     */
    public function atomicWrite(string $path, string $content): void
    {
        // ===== 原子写入：开始 =====
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建目录：' . $directory);
        }

        $temp = $path . '.tmp.' . bin2hex(random_bytes(6));
        if (file_put_contents($temp, $content, LOCK_EX) === false) {
            throw new RuntimeException('无法写入临时文件：' . $temp);
        }

        if (!rename($temp, $path)) {
            @unlink($temp);
            throw new RuntimeException('无法完成原子替换：' . $path);
        }
        // ===== 原子写入：结束 =====
    }

    /**
     * 清空目录内容，但保留目录本身。
     */
    public function clearDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
    }
}
