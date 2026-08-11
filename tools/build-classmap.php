<?php
declare(strict_types=1);

/**
 * AqTide 生产 ClassMap 生成器。
 */

$root = dirname(__DIR__);
$map = [];

// ==================== 开始：扫描 AqTide 类声明 ====================
foreach (['source/core', 'source/app', 'modules'] as $relative) {
    $directory = $root . '/' . $relative;
    if (!is_dir($directory)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $source = (string) file_get_contents($file->getPathname());
        if (preg_match('/namespace\s+([^;]+);/', $source, $ns) !== 1) {
            continue;
        }
        if (preg_match('/(?:final\s+)?(?:class|interface)\s+([A-Za-z_][A-Za-z0-9_]*)/', $source, $class) !== 1) {
            continue;
        }

        $fqcn = trim($ns[1]) . '\\' . $class[1];
        $map[$fqcn] = str_replace($root . '/', '', $file->getPathname());
    }
}
// ==================== 结束：扫描 AqTide 类声明 ====================

ksort($map);
$file = $root . '/storage/cache/classmap/classmap.php';
if (!is_dir(dirname($file))) {
    mkdir(dirname($file), 0775, true);
}
file_put_contents(
    $file,
    "<?php\ndeclare(strict_types=1);\nreturn " . var_export($map, true) . ";\n",
    LOCK_EX
);

fwrite(STDOUT, 'ClassMap 已生成：' . count($map) . " 个类。\n");
