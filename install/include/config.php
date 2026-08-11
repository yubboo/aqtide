<?php
declare(strict_types=1);

/**
 * AqTide Installer 站点配置生成器。
 */

/**
 * 预生成 aq-config.php 临时文件，但暂不激活站点配置。
 *
 * @param array<string, mixed> $database
 */
function aq_install_prepare_config(
    string $root,
    array $database,
    string $siteUrl,
    string $locale,
    string $installationId
): string {
    // ==================== 开始：防覆盖检查 ====================
    $target = $root . '/aq-config.php';
    if (file_exists($target) || is_link($target)) {
        throw new RuntimeException('aq-config.php 路径已存在，Installer 拒绝覆盖。');
    }
    $lockPath = $root . '/storage/private/install.lock';
    if (file_exists($lockPath) || is_link($lockPath)) {
        throw new RuntimeException('install.lock 已存在，Installer 拒绝再次生成站点配置。');
    }
    // ==================== 结束：防覆盖检查 ====================

    // ==================== 开始：配置内容生成 ====================
    $driver = (string) ($database['driver'] ?? 'mysql');
    $config = [
        'database' => [
            'driver' => $driver,
            'host' => (string) $database['host'],
            'port' => (int) $database['port'],
            'database' => (string) $database['database'],
            'username' => (string) $database['username'],
            'password' => (string) $database['password'],
            'prefix' => (string) $database['prefix'],
            'charset' => $driver === 'pgsql' ? 'UTF8' : 'utf8mb4',
        ],
        'site' => [
            'url' => rtrim($siteUrl, '/'),
        ],
        'app' => [
            'locale' => $locale,
            'installation_id' => $installationId,
        ],
        'security' => [
            'key' => bin2hex(random_bytes(32)),
        ],
    ];

    $redis = $database['redis'] ?? null;
    if (is_array($redis) && ($redis['enabled'] ?? false) === true) {
        $config['cache'] = [
            'driver' => 'redis',
            'prefix' => (string) ($redis['prefix'] ?? 'aqtide:'),
            'redis' => [
                'host' => (string) ($redis['host'] ?? '127.0.0.1'),
                'port' => (int) ($redis['port'] ?? 6379),
                'database' => (int) ($redis['database'] ?? 0),
                'password' => (string) ($redis['password'] ?? ''),
            ],
        ];
    }

    $content = "<?php\n"
        . "declare(strict_types=1);\n\n"
        . "/**\n"
        . " * AqTide 当前站点实例配置。\n"
        . " *\n"
        . " * 此文件由 Installer 首次生成；任何升级程序都不得覆盖。\n"
        . " */\n"
        . "return "
        . var_export($config, true)
        . ";\n";
    // ==================== 结束：配置内容生成 ====================

    // ==================== 开始：临时配置写入 ====================
    $temp = $root . '/.aq-config.installing.' . bin2hex(random_bytes(8)) . '.php';
    if (file_put_contents($temp, $content, LOCK_EX) === false) {
        throw new RuntimeException('无法写入站点配置临时文件，请检查根目录权限。');
    }

    @chmod($temp, 0600);

    return $temp;
    // ==================== 结束：临时配置写入 ====================
}

/**
 * 将准备好的临时配置原子激活为 aq-config.php。
 */
function aq_install_commit_config(string $root, string $temp): void
{
    // ==================== 开始：站点配置激活 ====================
    $target = $root . '/aq-config.php';

    if (file_exists($target) || is_link($target)) {
        @unlink($temp);
        throw new RuntimeException('aq-config.php 已存在，Installer 拒绝覆盖。');
    }
    if (!is_file($temp) || dirname($temp) !== $root) {
        throw new RuntimeException('站点配置临时文件无效。');
    }

    $lockPath = $root . '/storage/private/install.lock';
    if (!is_file($lockPath) || is_link($lockPath)) {
        throw new RuntimeException('install.lock 尚未以普通私有文件激活，拒绝激活 aq-config.php。');
    }

    $lock = json_decode((string) file_get_contents($lockPath), true);
    $prepared = require $temp;
    $lockInstallationId = is_array($lock) ? (string) ($lock['installation_id'] ?? '') : '';
    $configInstallationId = is_array($prepared) ? (string) ($prepared['app']['installation_id'] ?? '') : '';
    if ($lockInstallationId === '' || $configInstallationId === '' || !hash_equals($lockInstallationId, $configInstallationId)) {
        throw new RuntimeException('install.lock 与 aq-config.php 临时配置的 installation_id 不一致，拒绝激活配置。');
    }

    try {
        aq_install_publish_exclusive($temp, $target, 0640);
    } catch (Throwable $exception) {
        throw new RuntimeException(
            '数据库已经初始化并已写入 install.lock，但 aq-config.php 安全激活失败。'
            . '为防止重复安装，Installer 保持锁定；请检查根目录权限并人工恢复临时配置：'
            . $exception->getMessage(),
            0,
            $exception
        );
    }
    // ==================== 结束：站点配置激活 ====================
}
