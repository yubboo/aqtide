<?php
declare(strict_types=1);

/**
 * AqTide 0.1.29 Installer 阶段轨道与正式安装事务轨道回归测试。
 */

$root = dirname(__DIR__);
$template = (string) file_get_contents($root . '/install/template/page.php');
$script = (string) file_get_contents($root . '/install/static/install.js');
$css = (string) file_get_contents($root . '/install/static/install.css');
$licenseLanguage = require $root . '/source/i18n/zh-CN/install/lang_install.php';
$licenseDocument = is_array($licenseLanguage) ? (string) ($licenseLanguage['license_document'] ?? '') : '';
$errors = [];

if (str_contains($template, '$installProgressMap') || preg_match('/\[\s*1\s*=>\s*8\s*,\s*2\s*=>\s*24\s*,\s*3\s*=>\s*52\s*,\s*4\s*=>\s*78\s*\]/', $template) === 1) {
    $errors[] = 'Installer 仍然存在旧固定 8/24/52/78 进度映射。';
}

foreach (['data-progress-status', 'progressStageIndex', 'required_passed', 'install-progress__thumb'] as $required) {
    if (!str_contains($template, $required)) {
        $errors[] = 'Installer 模板缺少阶段轨道结构：' . $required;
    }
}

if (str_contains($template, "'license.eyebrow'")
    || str_contains($template, "'license.title'")
    || str_contains($template, "'license.description'")
    || str_contains($template, 'class="license-tip"')) {
    $errors[] = '许可页仍然在 LICENSE 正文之外重复展示标题说明或阅读提示卡。';
}

foreach (['animateProgress = false', 'initPage(oldProgress, true)', 'refreshInstallProgress', 'computeInstallProgress'] as $required) {
    if (!str_contains($script, $required)) {
        $errors[] = 'Installer JavaScript 缺少刷新静态落位或阶段推进逻辑：' . $required;
    }
}

if (!str_contains($script, '浏览器整页刷新直接落在当前状态')
    || !str_contains($script, '倒计时只更新右上角状态文字，绝不驱动顶部轨道、Stage 位移或粒子填充')) {
    $errors[] = '缺少整页刷新不重播或倒计时与轨道解耦规则。';
}

if (!str_contains($css, '0.1.21 单一轨道指示与许可区域填充')
    || !str_contains($css, '.install-progress__state')
    || !str_contains($css, '.stage--license .license-document')) {
    $errors[] = '缺少单一轨道指示或许可区域填充规则。';
}

if (str_contains($template, 'install-progress__milestones') || str_contains($css, '.install-progress__milestones')) {
    $errors[] = '进度轨道仍然叠加阶段圆点；只允许一个当前位置手柄。';
}

if (!str_contains($script, 'state.target > current + 0.1')
    || !str_contains($script, '绝不播放反向补间')
    || !str_contains($script, '完成度下降')) {
    $errors[] = 'Installer 缺少仅向前动画、回退静态落位规则。';
}

if (!str_contains($css, 'height: 100%;') || !str_contains($css, 'min-height: 400px;')) {
    $errors[] = '许可正文没有填充 Installer 内容区，可能再次出现大块空白。';
}

if (!str_contains($template, 'data-transaction-progress')
    || !str_contains($css, '.transaction-progress')
    || !str_contains($css, '#d58ce9')) {
    $errors[] = '正式安装阶段缺少独立蓝→深蓝→粉蓝粒子事务轨道。';
}
if (!str_contains($template, 'data-transaction-progress')
    || !str_contains($template, 'aria-valuenow="1"')
    || !str_contains($template, 'data-transaction-percent')) {
    $errors[] = '正式安装事务必须从真实 1% 起步并显示 1%-100% 数字提示。';
}

if (!str_contains($licenseDocument, 'Installer 阅读与确认流程')
    || !str_contains($licenseDocument, '“阅读完成”仅代表可以进行下一步确认')
    || str_contains($template, "file_get_contents($root . '/LICENSE')")) {
    $errors[] = '许可正文必须由 source/i18n/zh-CN/install/lang_install.php 提供，页面不得重新直接读取根 LICENSE。';
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 阶段轨道与正式安装事务轨道测试通过。\n");
