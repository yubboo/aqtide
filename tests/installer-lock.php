<?php
declare(strict_types=1);

/**
 * AqTide 重复安装硬锁与 installation_id 一致性测试。
 */

$root = dirname(__DIR__);
require_once $root . '/install/include/install.php';
require_once $root . '/install/include/state.php';
require_once $root . '/install/include/config.php';

$config = $root . '/aq-config.php';
$lock = aq_install_lock_path($root);

if (is_file($config) || is_file($lock)) {
    fwrite(STDERR, "测试目录已经安装，拒绝修改真实状态。\n");
    exit(2);
}

$errors = [];
$tempConfig = null;
$tempLock = null;

try {
    if (aq_install_state($root) !== 'uninstalled') {
        $errors[] = '初始状态必须为 uninstalled。';
    }

    // ==================== 开始：no-clobber 原子发布 ====================
    $publishTarget = $root . '/storage/private/.installer-publish-test';
    $publishTemp = $root . '/storage/private/.installer-publish-test.tmp';
    if (!is_dir(dirname($publishTarget))) {
        mkdir(dirname($publishTarget), 0775, true);
    }
    file_put_contents($publishTarget, 'existing');
    file_put_contents($publishTemp, 'new');
    try {
        aq_install_publish_exclusive($publishTemp, $publishTarget, 0600);
        $errors[] = '安全发布器不得覆盖已经存在的目标文件。';
    } catch (RuntimeException) {
        // expected
    }
    if ((string) file_get_contents($publishTarget) !== 'existing') {
        $errors[] = '安全发布器发生了目标覆盖。';
    }
    @unlink($publishTarget);
    @unlink($publishTemp);
    // ==================== 结束：no-clobber 原子发布 ====================

    $installationId = bin2hex(random_bytes(16));
    $database = [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'aqtide_test',
        'username' => 'test',
        'password' => 'secret',
        'prefix' => 'aq_',
        'redis' => ['enabled' => false],
    ];

    $tempConfig = aq_install_prepare_config($root, $database, 'https://example.test', 'zh-CN', $installationId);
    $tempLock = aq_install_prepare_lock($root, '0.1.29', $installationId);
    aq_install_commit_lock($root, $tempLock);
    $tempLock = null;

    if (aq_install_state($root) !== 'locked_without_config') {
        $errors[] = 'install.lock 激活后、配置未激活前必须进入 locked_without_config。';
    }

    try {
        aq_install_assert_installable($root);
        $errors[] = 'install.lock 存在时 aq_install_assert_installable 必须拒绝。';
    } catch (RuntimeException) {
        // expected
    }

    aq_install_commit_config($root, $tempConfig);
    $tempConfig = null;

    if (aq_install_state($root) !== 'installed') {
        $errors[] = 'aq-config.php 激活后必须进入 installed。';
    }

    $loaded = require $config;
    if (!is_array($loaded) || ($loaded['app']['installation_id'] ?? '') !== $installationId) {
        $errors[] = 'aq-config.php installation_id 与安装事务不一致。';
    }

    $lockData = json_decode((string) file_get_contents($lock), true);
    if (!is_array($lockData) || ($lockData['installation_id'] ?? '') !== $installationId) {
        $errors[] = 'install.lock installation_id 与安装事务不一致。';
    }
} catch (Throwable $exception) {
    $errors[] = $exception->getMessage();
} finally {
    if (is_string($tempConfig)) {
        @unlink($tempConfig);
    }
    if (is_string($tempLock)) {
        @unlink($tempLock);
    }
    @unlink($config);
    @unlink($lock);
    @unlink($root . '/storage/private/.installer-publish-test');
    @unlink($root . '/storage/private/.installer-publish-test.tmp');
}


// ==================== 开始：跨 Session 安装执行锁 ====================
$executionLock = null;
try {
    $executionLock = aq_install_acquire_execution_lock($root);
    try {
        $second = aq_install_acquire_execution_lock($root);
        aq_install_release_execution_lock($second);
        $errors[] = '全局 Installer 执行锁允许第二个并发安装进入。';
    } catch (RuntimeException) {
        // expected
    }
} catch (Throwable $exception) {
    $errors[] = 'Installer 执行锁测试失败：' . $exception->getMessage();
} finally {
    aq_install_release_execution_lock($executionLock);
}
// ==================== 结束：跨 Session 安装执行锁 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 重复安装硬锁检查通过。\n");
