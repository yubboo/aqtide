<?php
declare(strict_types=1);

/**
 * AqTide 源码静态基础检查。
 */

$root = dirname(__DIR__);
$errors = [];

// ==================== 开始：PHP 语法检查 ====================
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }

    $path = $file->getPathname();
    $relative = str_replace($root . DIRECTORY_SEPARATOR, '', $path);

    // AqTpl 主题源文件虽然是 .php 后缀，但不是 PHP 程序，交给 AqTpl Compiler 检查。
    if (preg_match('#^extensions/themes/[^/]+/(common|site|forum|blog|ai|user|error|layouts|units)/#', str_replace('\\', '/', $relative)) === 1) {
        $source = (string) file_get_contents($path);
        if (stripos($source, '<?php') !== false || str_contains($source, '<?=')) {
            $errors[] = 'AqTpl 源 View 含原生 PHP 标签：' . $relative;
        }
        continue;
    }

    $output = [];
    $status = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $status);
    if ($status !== 0) {
        $errors[] = 'PHP 语法错误：' . $relative . ' :: ' . implode(' ', $output);
    }
}
// ==================== 结束：PHP 语法检查 ====================

// ==================== 开始：成对注释检查 ====================
// 复杂流程允许多组，但每一组“开始/结束”标题必须完全一致；只比数量会漏掉配错标题。
foreach ($iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
) as $file) {
    if (!$file->isFile() || !in_array(strtolower($file->getExtension()), ['php', 'js', 'css'], true)) {
        continue;
    }

    $text = (string) file_get_contents($file->getPathname());
    preg_match_all('/开始：([^\r\n=*\/]+?)(?:\s*=+|\s*\*\/|\s*$)/u', $text, $starts);
    preg_match_all('/结束：([^\r\n=*\/]+?)(?:\s*=+|\s*\*\/|\s*$)/u', $text, $ends);

    $countLabels = static function (array $labels): array {
        $counts = [];
        foreach ($labels as $label) {
            $label = trim((string) $label);
            if ($label === '') {
                continue;
            }
            $counts[$label] = ($counts[$label] ?? 0) + 1;
        }
        ksort($counts);
        return $counts;
    };

    if ($countLabels($starts[1] ?? []) !== $countLabels($ends[1] ?? [])) {
        $errors[] = '“开始/结束”注释必须成对且标题一致：' . str_replace($root . DIRECTORY_SEPARATOR, '', $file->getPathname());
    }
}
// ==================== 结束：成对注释检查 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "源码基础检查通过。\n");
