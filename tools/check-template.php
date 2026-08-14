<?php
declare(strict_types=1);

/**
 * AqTpl 全主题编译检查。
 */

$root = dirname(__DIR__);
$app = require $root . '/app.php';
$app->boot();

$theme = (string) $app->config()->get('theme.active', 'default');
$targets = [];
$errors = [];

// ==================== 开始：收集活动主题根目录模板与单位 ====================
foreach ([
    [$root . '/extensions/themes/' . $theme, ''],
    [$root . '/extensions/themes/' . $theme . '/units', 'units/'],
] as [$directory, $prefix]) {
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

        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1, -4));
        if ($prefix === '' && in_array(strtok($relative, '/'), ['units', 'i18n'], true)) {
            continue;
        }

        $logical = $prefix . $relative;

        $targets[] = str_replace('\\', '/', $logical);
    }
}
// ==================== 结束：收集活动主题根目录模板与单位 ====================

$targets = array_values(array_unique($targets));

// ==================== 开始：逐个编译执行 ====================
foreach ($targets as $logical) {
    try {
        $context = $app->publicContext([
            'area' => 'audit',
            'title' => 'AqTpl Audit',
        ]);
        $context['thread'] = [
            'title' => '测试主题',
            'content' => new \AqTide\Core\Template\SafeHtml('<p>安全正文</p>'),
            'author' => ['name' => 'AqTide'],
            'created_at' => '2026-08-10',
        ];
        $context['posts'] = [];
        $context['post'] = [
            'author' => ['name' => 'AqTide'],
            'content' => new \AqTide\Core\Template\SafeHtml('<p>帖子</p>'),
        ];
        $context['loop'] = ['index' => 1];

        $app->template()->render($logical, $context);
    } catch (Throwable $exception) {
        $errors[] = $logical . ' :: ' . $exception->getMessage();
    }
}
// ==================== 结束：逐个编译执行 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'AqTpl 检查通过：' . count($targets) . " 个 View。\n");
