<?php
declare(strict_types=1);

/**
 * AqTide 0.1.29 Installer 环境检测摘要与错误反馈布局回归测试。
 */

$root = dirname(__DIR__);
$template = (string) file_get_contents($root . '/install/template/page.php');
$css = (string) file_get_contents($root . '/install/static/install.css');
$errors = [];

// ==================== 开始：步骤外壳边界 ====================
if (!str_contains($template, 'install-shell install-shell--step-<?= $step ?>')) {
    $errors[] = 'Installer 外壳缺少按步骤生成的 install-shell--step-{n} 类。';
}

if (!str_contains($css, '0.1.29 Installer 统一桌面舞台与底栏错误提示')
    || !str_contains($css, '.stage--checks')
    || !str_contains($css, 'width: min(100%, 1080px);')) {
    $errors[] = '环境检测没有继承 0.1.29 统一桌面舞台与内容宽度。';
}
if (preg_match('/\.install-shell--step-3\s*\{[^}]*\b(?:width|height)\s*:/s', $css) === 1) {
    $errors[] = '环境检测不得再拥有独立于其他步骤的外壳宽高。';
}
// ==================== 结束：步骤外壳边界 ====================


// ==================== 开始：顶部环境摘要位置 ====================
$progressPosition = strpos($template, 'class="install-progress"');
$summaryPosition = strpos($template, 'install-progress__environment-summary');
$stageChecksPosition = strpos($template, 'class="stage stage--checks"');
if ($progressPosition === false || $summaryPosition === false || $stageChecksPosition === false
    || !($progressPosition < $summaryPosition && $summaryPosition < $stageChecksPosition)) {
    $errors[] = '环境检测三项摘要必须位于顶部安装轨道内，并在检测详情舞台之前居中展示。';
}
if (!str_contains($css, '.install-progress__environment-summary')
    || !str_contains($css, 'width: min(760px, 88%);')
    || !str_contains($css, 'margin: 2px auto 0;')) {
    $errors[] = '环境检测顶部摘要缺少居中紧凑布局。';
}
// ==================== 结束：顶部环境摘要位置 ====================

// ==================== 开始：错误反馈位置 ====================
$alertPosition = strpos($template, 'environment-action-alert');
$refreshPosition = strpos($template, "aq_install_text(\$root, \$locale, 'check', 'refresh')", $alertPosition === false ? 0 : $alertPosition);

if ($alertPosition === false || $refreshPosition === false) {
    $errors[] = '环境检测底栏缺少“错误提示 → 重新检测”操作组。';
} elseif ($alertPosition > $refreshPosition || ($refreshPosition - $alertPosition) > 1800) {
    $errors[] = '环境检测错误提示必须紧邻并位于“重新检测”左侧。';
}

if (!str_contains($template, "notice--environment-fallback")
    || !str_contains($css, '.notice--environment-fallback')
    || !str_contains($css, '@media (max-width: 980px), (hover: none) and (pointer: coarse)')) {
    $errors[] = '环境检测必须保留移动/触控环境的内容区错误提示降级。';
}
// ==================== 结束：错误反馈位置 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 环境检测舞台与错误反馈布局回归测试通过。\n");
