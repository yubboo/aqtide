<?php
declare(strict_types=1);

/**
 * AqTide 安装完成后的单一用途清理入口。
 *
 * 仅允许刚完成安装的同一 Installer Session 通过 POST + CSRF 删除根目录 install/。
 * 本入口不能修改配置、数据库或安装锁，不提供任何重新安装能力。
 */

$root = dirname(__DIR__);
require_once $root . '/autoload.php';
require_once __DIR__ . '/include/install.php';
require_once __DIR__ . '/include/state.php';

aq_install_security_headers();
aq_install_enforce_request_size(32768);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

try {
    aq_install_assert_same_origin_request();
    if (!aq_install_verify_csrf($_POST['_token'] ?? null)) {
        throw new RuntimeException('Installer CSRF 校验失败。');
    }

    $completedId = aq_install_completed_id();
    if ($completedId === '') {
        throw new RuntimeException('安装完成凭据已失效，拒绝在线删除 install/。请在服务器上手动删除。');
    }
    if (!aq_install_config_exists($root) || !aq_install_lock_exists($root)) {
        throw new RuntimeException('站点安装状态不完整，拒绝执行 Installer 自删除。');
    }

    $lock = json_decode((string) file_get_contents(aq_install_lock_path($root)), true);
    $lockId = is_array($lock) ? (string) ($lock['installation_id'] ?? '') : '';
    if ($lockId === '' || !hash_equals($lockId, $completedId)) {
        throw new RuntimeException('安装完成凭据与 install.lock 不匹配，拒绝删除。');
    }

    $installRoot = realpath(__DIR__);
    $realRoot = realpath($root);
    if ($installRoot === false || $realRoot === false || is_link(__DIR__)) {
        throw new RuntimeException('Installer 目录边界异常，拒绝删除。');
    }
    $expectedRoot = $realRoot . DIRECTORY_SEPARATOR . 'install';
    if ($installRoot !== $expectedRoot) {
        throw new RuntimeException('Installer 目录边界异常，拒绝删除。');
    }

    $paths = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($installRoot, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        $paths[] = $item->getPathname();
    }

    $removePath = static function (string $path): bool {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            clearstatcache(true, $path);
            if (!file_exists($path) && !is_link($path)) {
                return true;
            }
            if (is_link($path) || is_file($path)) {
                if (@unlink($path)) {
                    return true;
                }
            } elseif (is_dir($path) && @rmdir($path)) {
                return true;
            }
            usleep(100000);
        }

        clearstatcache(true, $path);
        return !file_exists($path) && !is_link($path);
    };

    foreach ($paths as $path) {
        if (!str_starts_with($path, $installRoot . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('检测到越界路径，已停止删除。');
        }
        if (is_link($path) || is_file($path)) {
            if (!$removePath($path)) {
                throw new RuntimeException('删除 Installer 文件失败：' . basename($path));
            }
        } elseif (is_dir($path) && !$removePath($path)) {
            throw new RuntimeException('删除 Installer 子目录失败：' . basename($path));
        }
    }

    // 当前脚本已经载入内存，可以安全删除自身目录。
    if (!@rmdir($installRoot)) {
        throw new RuntimeException('Installer 文件已清理，但 install/ 根目录删除失败，请手动删除空目录。');
    }

    aq_install_session_finish();
    aq_install_json(['ok' => true, 'message' => 'install/ 已安全删除。']);
} catch (Throwable $exception) {
    aq_install_json(['ok' => false, 'message' => $exception->getMessage()], 422);
}
