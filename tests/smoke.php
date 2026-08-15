<?php
declare(strict_types=1);

/**
 * AqTide 0.1.85 最小可运行 Smoke Test。
 */

$root = dirname(__DIR__);
$app = require $root . '/app.php';
$app->boot();

$errors = [];

// ==================== 开始：Application 基础验证 ====================
if ($app->config()->get('app.version') !== '0.1.85') {
    $errors[] = 'Application 版本读取失败。';
}

if ($app->router()->url('site.home') !== '/') {
    $errors[] = 'Site 命名路由生成失败。';
}

if ($app->router()->url('forum.home') !== '/forum') {
    $errors[] = 'Forum 命名路由生成失败。';
}
// ==================== 结束：Application 基础验证 ====================

// ==================== 开始：AqTpl 首页渲染 ====================
$html = $app->template()->render(
    'site/index',
    $app->publicContext([
        'area' => 'site',
        'title' => 'AqTide',
    ])
);

if (!str_contains($html, 'AqTide')) {
    $errors[] = 'AqTpl 首页渲染失败。';
}

if (!preg_match('#/__aqtide/theme/default/css/common\.css\?v=[a-f0-9]{64}#', $html)) {
    $errors[] = '主题 CSS 编译资源 URL 输出失败。';
}
if (!str_contains($html, 'aq-home__portal-grid')
    || !str_contains($html, '还没有已发布的文章')) {
    $errors[] = '首页内容门户模板或博客空状态没有渲染。';
}

$homeResponse = $app->router()->dispatch(new AqTide\Core\Http\Request('GET', '/'));
if ($homeResponse->status() !== 200 || !str_contains($homeResponse->content(), 'aq-home__hero-image')) {
    $errors[] = '首页路由的大屏内容入口渲染失败。';
}
// ==================== 结束：AqTpl 首页渲染 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Smoke Test 通过。\n");
