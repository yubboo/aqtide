<?php
declare(strict_types=1);

/**
 * AqTide 正式包构建器。
 *
 * 采用白名单复制，禁止“开发目录先复制再删除”的反向构建方式，
 * 从机制上降低开发文件泄露到正式包的风险。
 */

$root = dirname(__DIR__);
$config = is_file($root . '/config/config_global.php') ? require $root . '/config/config_global.php' : [];
$version = is_array($config) ? (string) ($config['app']['version'] ?? 'dev') : 'dev';
$target = $argv[1] ?? ($root . '/../AqTide-' . $version . '-release');

$allow = [
    'app.php',
    'autoload.php',
    'aq-config-sample.php',
    'README.md',
    'LICENSE',
    'updata-log.md',
    'install',
    'public',
    'source',
    'modules',
    'extensions',
    'config',
    'storage',
    'bin',
    'vendor',
];

if (is_dir($target)) {
    remove_tree($target);
}
mkdir($target, 0775, true);

// ==================== 开始：正式包白名单复制 ====================
foreach ($allow as $relative) {
    $source = $root . '/' . $relative;
    if (!file_exists($source)) {
        continue;
    }

    copy_tree($source, rtrim($target, '/') . '/' . $relative);
}
// ==================== 结束：正式包白名单复制 ====================

// ==================== 开始：正式包缓存清理 ====================
foreach ([
    'storage/cache',
    'storage/logs',
    'storage/sessions',
    'storage/queue',
    'storage/temp',
    'storage/locks',
] as $relative) {
    clear_contents(rtrim($target, '/') . '/' . $relative);
}
// ==================== 结束：正式包缓存清理 ====================

fwrite(STDOUT, '正式包已构建：' . $target . PHP_EOL);

/**
 * 递归白名单复制。
 */
function copy_tree(string $source, string $target): void
{
    if (is_file($source)) {
        $directory = dirname($target);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        copy($source, $target);
        return;
    }

    if (!is_dir($target)) {
        mkdir($target, 0775, true);
    }

    foreach (scandir($source) ?: [] as $name) {
        if ($name === '.' || $name === '..' || $name === '.gitkeep' || $name === '.DS_Store') {
            continue;
        }

        copy_tree($source . '/' . $name, $target . '/' . $name);
    }
}

/**
 * 删除整个目录树。
 */
function remove_tree(string $directory): void
{
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($directory);
}

/**
 * 清空运行目录内容但保留目录。
 */
function clear_contents(string $directory): void
{
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $item) {
        // 正式包保留既定目录骨架，只清理运行时生成文件。
        if ($item->isFile()) {
            @unlink($item->getPathname());
        }
    }
}
