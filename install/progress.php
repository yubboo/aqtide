<?php
declare(strict_types=1);

/**
 * AqTide Installer 正式安装进度查询入口。
 *
 * 该入口只读取 storage/temp 下的私有事务状态，不执行任何数据库写操作。
 * 请求必须同时持有当前 Installer Session 与随机事务令牌。
 */

$root = dirname(__DIR__);

require_once $root . '/autoload.php';
require_once __DIR__ . '/include/install.php';

aq_install_security_headers();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['ok' => false, 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    aq_install_session_start();
    $token = strtolower(trim((string) ($_SERVER['HTTP_X_AQTIDE_INSTALL_TRANSACTION'] ?? '')));
    if (!aq_install_verify_transaction_token($token)) {
        throw new RuntimeException('Installer 安装事务令牌无效或已过期。');
    }

    aq_install_progress_prune($root);
    $progress = aq_install_progress_read($root, $token);
    if ($progress === null) {
        $progress = [
            'type' => 'progress',
            'ok' => true,
            'percent' => 1,
            'stage' => 'starting',
            'message' => '正在等待服务器启动安装事务…',
            'updated_at' => time(),
        ];
    }

    echo json_encode($progress, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'type' => 'error',
        'message' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
