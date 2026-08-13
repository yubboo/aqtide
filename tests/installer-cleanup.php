<?php
declare(strict_types=1);

/**
 * 安装完成后 install/ 自删除入口安全边界静态回归检查。
 * 不在开发源码树上真实执行删除，避免测试误删测试目标本身。
 */

$root = dirname(__DIR__);
$cleanup = (string) file_get_contents($root . '/install/cleanup.php');
$public = (string) file_get_contents($root . '/public/index.php');
$helper = (string) file_get_contents($root . '/install/include/install.php');
$template = (string) file_get_contents($root . '/install/template/page.php');
$javascript = (string) file_get_contents($root . '/install/static/install.js');
$errors = [];

foreach ([
    "REQUEST_METHOD'] !== 'POST'",
    'aq_install_enforce_request_size(32768)',
    'aq_install_assert_same_origin_request()',
    'aq_install_verify_csrf',
    'aq_install_completed_id()',
    'aq_install_config_exists($root)',
    'aq_install_lock_exists($root)',
    'hash_equals($lockId, $completedId)',
    'realpath(__DIR__)',
    'is_link(__DIR__)',
    'RecursiveDirectoryIterator',
    'str_starts_with($path, $installRoot . DIRECTORY_SEPARATOR)',
    'aq_install_session_finish()',
] as $needle) {
    if (!str_contains($cleanup, $needle)) {
        $errors[] = 'Installer 自删除入口缺少安全边界：' . $needle;
    }
}

if (!str_contains($public, "if (\$path === '/install/cleanup')")
    || !str_contains($public, '!$configExists || !$installLockExists')) {
    $errors[] = 'public/index.php 只有在配置与安装锁同时存在时才允许进入 cleanup.php。';
}
if (!str_contains($helper, "'_aq_install_completed_at' => time()")
    || !str_contains($helper, '$time < time() - 86400')) {
    $errors[] = '在线删除凭据必须是短时一次性安装完成态。';
}
foreach (['aq_install_commit_config', 'aq_install_database_initialize', 'unlink($root . \'/aq-config.php\')'] as $forbidden) {
    if (str_contains($cleanup, $forbidden)) {
        $errors[] = 'cleanup.php 禁止修改配置或数据库：' . $forbidden;
    }
}
if (!str_contains($template, 'id="delete-install-modal"')
    || !str_contains($template, 'id="confirm-delete-installer"')
    || !str_contains($javascript, 'function initDeleteModal()')
    || !str_contains($javascript, 'modal.hidden = false')
    || !str_contains($javascript, 'confirm.addEventListener(\'click\', cleanupInstaller)')) {
    $errors[] = '完成页缺少删除二次确认弹窗或确认按钮绑定。';
}
if (!str_contains($template, '$installAssetVersion')
    || !str_contains($template, 'filemtime($root . \'/install/static/install.js\')')) {
    $errors[] = 'Installer 静态资源缺少按文件变更时间的缓存刷新，旧 JS 可能导致删除按钮跳过二次确认。';
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 安装完成自删除安全边界检查通过。\n");
