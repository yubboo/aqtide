<?php
declare(strict_types=1);

/**
 * AqTide 0.1.39 Installer 统一桌面可视舞台回归测试。
 */

$root = dirname(__DIR__);
$css = (string) file_get_contents($root . '/install/static/install.css');
$errors = [];

// ==================== 开始：统一外壳尺寸 ====================
if (!str_contains($css, '0.1.29 Installer 统一桌面舞台与底栏错误提示')
    || !str_contains($css, '@media (min-width: 981px)')
    || !str_contains($css, '.install-shell {')
    || !str_contains($css, 'width: min(1340px, calc(100vw - 28px));')
    || !str_contains($css, 'height: min(960px, calc(100svh - 100px));')
    || !str_contains($css, 'min-height: min(700px, calc(100svh - 100px));')
    || !str_contains($css, 'padding-block: 50px;')) {
    $errors[] = '标准 Installer 桌面外壳没有保留约 50px 上下视口留白，或统一 1340×960 自适应舞台被破坏。';
}
// ==================== 结束：统一外壳尺寸 ====================

// ==================== 开始：统一内容宽度 ====================
foreach ([
    '.stage--checks',
    '.stage--license',
    '.stage--configure',
    '.stage--site',
    '.stage--review',
    '.stage--installing',
    '.stage--finish',
] as $selector) {
    if (!str_contains($css, $selector)) {
        $errors[] = '统一舞台缺少步骤选择器：' . $selector;
    }
}

if (!str_contains($css, 'width: min(100%, 1080px);')
    || !str_contains($css, '.stage-heading {')
    || !str_contains($css, 'max-width: 920px;')) {
    $errors[] = '标准步骤内容宽度或标题宽度没有统一扩大。';
}
// ==================== 结束：统一内容宽度 ====================

// ==================== 开始：禁止单步骤外壳特例 ====================
if (preg_match('/\.install-shell--step-3\s*\{[^}]*\bwidth\s*:/s', $css) === 1
    || preg_match('/\.install-shell--step-3\s*\{[^}]*\bheight\s*:/s', $css) === 1) {
    $errors[] = '环境检测页仍然保留独立外壳宽高，标准步骤必须共享同一可视舞台。';
}
// ==================== 结束：禁止单步骤外壳特例 ====================

// ==================== 开始：短屏安全收缩 ====================
if (!str_contains($css, '@media (min-width: 981px) and (max-height: 820px)')
    || !str_contains($css, 'height: calc(100svh - 48px);')
    || !str_contains($css, 'padding-block: 24px;')
    || !str_contains($css, 'min-height: 0;')) {
    $errors[] = '统一桌面舞台缺少短屏安全收缩与最外层留白，可能再次贴近浏览器边缘。';
}
// ==================== 结束：短屏安全收缩 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 统一桌面可视舞台回归测试通过。\n");
