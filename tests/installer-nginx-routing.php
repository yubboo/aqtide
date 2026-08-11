<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$public = (string) file_get_contents($root . '/public/index.php');
$install = (string) file_get_contents($root . '/install/include/install.php');
$installerIndex = (string) file_get_contents($root . '/install/index.php');
$template = (string) file_get_contents($root . '/install/template/page.php');
$js = (string) file_get_contents($root . '/install/static/install.js');
$errors = [];

foreach (['/install/setup', '/install/progress', '/install/cleanup'] as $route) {
    if (!str_contains($public, "'{$route}'")) {
        $errors[] = "public/index.php 缺少无扩展名动作路由 {$route}";
    }
}
if (!str_contains($install, "return '/install/setup'")) {
    $errors[] = '最终安装表单仍未使用 /install/setup。';
}
if (!str_contains($template, "'installProgressUrl' => '/install/progress'")) {
    $errors[] = 'Runtime 仍未使用 /install/progress。';
}
foreach ([
    "'installSetupBridgeUrl' => '/index.php?__aq_install=setup'",
    "'installProgressBridgeUrl' => '/index.php?__aq_install=progress'",
    "'installCleanupBridgeUrl' => '/index.php?__aq_install=cleanup'",
] as $bridge) {
    if (!str_contains($template, $bridge)) {
        $errors[] = "Runtime 缺少 Installer 物理前端桥接：{$bridge}";
    }
}
if (!str_contains($public, "'setup' => '/install/setup'")
    || !str_contains($public, "'progress' => '/install/progress'")
    || !str_contains($public, "'cleanup' => '/install/cleanup'")
    || !str_contains($public, "__aq_install")) {
    $errors[] = 'public/index.php 缺少固定白名单 Installer 桥接。';
}
if (!str_contains($js, 'fetchInstallerAction') || !str_contains($js, 'response.status === 404 || response.status === 405')) {
    $errors[] = 'Installer 前端没有在 404/405 时自动回退 public/index.php。';
}
if (!str_contains($installerIndex, "defined('AQTIDE_INSTALL_HTTP_ROUTE')")
    || !str_contains($installerIndex, "constant('AQTIDE_INSTALL_HTTP_ROUTE')")) {
    $errors[] = 'Installer 最终事务没有识别 public front controller 传入的规范桥接路由。';
}
if (!str_contains($js, "fetchInstallerAction('cleanup', '/install/cleanup'")) {
    $errors[] = '安装后清理没有使用 /install/cleanup + public/index.php 双路径。';
}
foreach (['/install/setup-config.php', '/install/progress.php', '/install/cleanup.php'] as $legacy) {
    if (str_contains($js, $legacy) || str_contains($template, $legacy)) {
        $errors[] = "前端仍暴露 PHP 动作 URL {$legacy}";
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}
fwrite(STDOUT, "Installer OpenResty/Nginx 无扩展名路由 + public/index.php 物理桥接检查通过。\n");
