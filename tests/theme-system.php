<?php
declare(strict_types=1);

/**
 * AqTide 0.1.85 主题、模板覆盖与编译资源回归测试。
 *
 * 主要职责：
 * - 验证 default_*.json、默认主题模板和主题资源的新运行边界。
 * - 验证 CSS / JavaScript 编译缓存只落到 storage/cache/theme/。
 *
 * 关联文件：
 * - /source/core/extension/ThemeManager.php
 * - /source/core/theme/Assets.php
 * - /extensions/themes/default/
 */

use AqTide\Core\Http\Request;

$root = dirname(__DIR__);
$app = require $root . '/app.php';
$app->boot();
$errors = [];

// ==================== 开始：旧主题运行入口移除验证 ====================
if (!is_file($root . '/extensions/themes/default/default_aqtide.json')
    || is_file($root . '/extensions/themes/default/manifest.json')
    || is_file($root . '/public/static/css/common.css')
    || is_file($root . '/public/static/js/common.js')
    || is_dir($root . '/source/app/site/templates')
    || is_dir($root . '/extensions/themes/default/templates')) {
    $errors[] = '旧主题描述、系统模板目录或公共 CSS/JS 入口仍然存在。';
}
foreach (['views', 'fragments'] as $legacyDirectory) {
    $directory = $root . '/extensions/themes/default/' . $legacyDirectory;
    if (!is_dir($directory)) {
        continue;
    }

    $files = array_filter(iterator_to_array(new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    )), static fn (SplFileInfo $file): bool => $file->isFile());
    if ($files !== []) {
        $errors[] = '旧主题目录仍含有可执行模板文件：' . $legacyDirectory;
    }
}
// ==================== 结束：旧主题运行入口移除验证 ====================

// ==================== 开始：默认主题模板与新资源路由验证 ====================
$html = $app->template()->render('site/index', $app->publicContext(['area' => 'site']));
if (!is_file($root . '/extensions/themes/default/layouts/site.php')
    || !is_file($root . '/extensions/themes/default/common/header.php')
    || !is_file($root . '/extensions/themes/default/common/footer.php')) {
    $errors[] = '默认主题根目录缺少布局或公共模板。';
}
if (!str_contains($html, '/__aqtide/theme/default/css/common.css?v=')
    || !str_contains($html, '/__aqtide/theme/default/js/common.js?v=')) {
    $errors[] = '默认主题模板没有使用新的主题 CSS/JS 资源标签。';
}
$commonCss = $app->themeAssets()->response('css', 'common', 'default')->content();
if (!str_contains($commonCss, '.aq-user-menu__panel-card')
    || !str_contains($commonCss, 'color: var(--aq-color-text)')) {
    $errors[] = '用户下拉菜单没有使用白底可读文字颜色。';
}
if (!is_file($root . '/extensions/themes/default/static/images/auth-background.jpg')
    || !str_contains($commonCss, '/__aqtide/theme/default/static/images/auth-background.jpg')) {
    $errors[] = '前台认证页缺少主题背景图片或 CSS 资源引用。';
}
if (!is_file($root . '/extensions/themes/default/static/images/home-hero.jpg')
    || !str_contains($html, 'static/images/home-hero.jpg')) {
    $errors[] = '首页大屏主题背景图片或模板引用缺失。';
}

foreach (['images', 'fonts', 'css', 'js'] as $staticDirectory) {
    if (!is_dir($root . '/extensions/themes/default/static/' . $staticDirectory)) {
        $errors[] = '默认主题缺少 static/' . $staticDirectory . '/ 目录。';
    }
}

foreach ([
    ['/__aqtide/theme/default/css/common.css', 'var(--aq-color-primary)'],
    ['/__aqtide/theme/default/js/common.js', 'window.AqTide'],
] as [$path, $needle]) {
    $response = $app->router()->dispatch(new Request('GET', $path));
    if ($response->status() !== 200 || !str_contains($response->content(), $needle)) {
        $errors[] = '主题资源路由输出失败：' . $path;
    }
}
// ==================== 结束：默认主题模板与新资源路由验证 ====================

$staticUrl = $app->themeAssets()->staticUrl('images', 'placeholder.svg', 'default');
if ($staticUrl !== '/__aqtide/theme/default/static/images/placeholder.svg') {
    $errors[] = '主题图片 URL 生成失败。';
}
$staticResponse = $app->router()->dispatch(new Request('GET', '/__aqtide/theme/default/static/images/placeholder.svg'));
if ($staticResponse->status() !== 200 || !str_contains($staticResponse->content(), '<svg')) {
    $errors[] = '主题图片静态资源路由输出失败。';
}

// ==================== 开始：主题编译缓存位置验证 ====================
foreach (['common.css', 'forum.css', 'blog.css', 'ai.css', 'editor.css'] as $bundle) {
    if (!is_file($root . '/storage/cache/theme/css/default/' . $bundle)) {
        $errors[] = '缺少主题 CSS 编译缓存：' . $bundle;
    }
}
foreach (['common.js', 'forum.js', 'blog.js', 'ai.js', 'editor.js'] as $bundle) {
    if (!is_file($root . '/storage/cache/theme/js/default/' . $bundle)) {
        $errors[] = '缺少主题 JavaScript 编译缓存：' . $bundle;
    }
}
if (is_dir($root . '/data/cache')) {
    $errors[] = '主题迁移不得创建 Discuz data/cache 目录。';
}
// ==================== 结束：主题编译缓存位置验证 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "主题系统迁移检查通过。\n");
