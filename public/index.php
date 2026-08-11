<?php
declare(strict_types=1);

/**
 * AqTide HTTP 唯一主入口。
 *
 * 安装边界：
 * - `/` 与业务 URL 永远属于正式 Application；
 * - `/install/` 永远属于独立 Installer；
 * - 未安装时业务 URL 只重定向到 `/install/`；
 * - aq-config.php 或 install.lock 任一存在，都禁止重新安装；
 * - install.lock 存在但 aq-config.php 丢失时进入恢复状态，绝不自动重装。
 */

$root = dirname(__DIR__);
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
$configPath = $root . '/aq-config.php';
$installLockPath = $root . '/storage/private/install.lock';
$configExists = file_exists($configPath) || is_link($configPath);
$installLockExists = file_exists($installLockPath) || is_link($installLockPath);
$installer = $root . '/install/index.php';
$setupConfig = $root . '/install/setup-config.php';
$installerCleanup = $root . '/install/cleanup.php';
$installerProgress = $root . '/install/progress.php';

/**
 * 输出同站点重定向并终止请求。
 */
$redirect = static function (string $location, int $status = 302): never {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Location: ' . $location, true, $status);
    exit;
};

/**
 * 输出安装恢复错误并终止请求。
 */
$installationRecovery = static function (string $message, int $status = 503): never {
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Robots-Tag: noindex, nofollow', true);
    echo $message;
    exit;
};

// ==================== 开始：Installer 物理前端桥接 ====================
// 关键安装动作优先使用无扩展名路由；如果面板伪静态/try_files 配置异常，
// 前端会退回到真实存在的 public/index.php，并通过固定白名单参数继续分流。
// 这样既不公开根目录 install/*.php，也不依赖 OpenResty 必须正确改写 POST/GET 子路径。
if ($path === '/index.php') {
    $bridgeAction = $_GET['__aq_install'] ?? null;
    $bridgeRoutes = [
        'setup' => '/install/setup',
        'progress' => '/install/progress',
        'cleanup' => '/install/cleanup',
    ];

    if (is_string($bridgeAction) && isset($bridgeRoutes[$bridgeAction])) {
        $path = $bridgeRoutes[$bridgeAction];
        if (!defined('AQTIDE_INSTALL_HTTP_ROUTE')) {
            define('AQTIDE_INSTALL_HTTP_ROUTE', $path);
        }
    }
}
// ==================== 结束：Installer 物理前端桥接 ====================

// ==================== 开始：Installer PHP 伪路径兼容 ====================
// Web Root 指向 public/ 时，Nginx/OpenResty 的 `location ~ \.php$` 可能抢先处理
// /install/*.php，导致去寻找 public/install/*.php。公开动作 URL 因此统一使用无扩展名路由。
$installerLegacyRoutes = [
    '/install/setup-config.php' => '/install/setup',
    '/install/progress.php' => '/install/progress',
    '/install/cleanup.php' => '/install/cleanup',
];
if (isset($installerLegacyRoutes[$path])) {
    $query = parse_url($requestUri, PHP_URL_QUERY);
    $location = $installerLegacyRoutes[$path] . (is_string($query) && $query !== '' ? '?' . $query : '');
    $redirect($location, 308);
}
// ==================== 结束：Installer PHP 伪路径兼容 ====================

// ==================== 开始：Installer 规范路径 ====================
if ($path === '/install' || $path === '/install/index.php') {
    $query = parse_url($requestUri, PHP_URL_QUERY);
    $location = '/install/' . (is_string($query) && $query !== '' ? '?' . $query : '');
    $redirect($location);
}
// ==================== 结束：Installer 规范路径 ====================

// ==================== 开始：安装器静态资源安全代理 ====================
if (str_starts_with($path, '/install/static/')) {
    // 已安装站点不再公开 Installer 静态资源；建议安装后物理删除 install/。
    if ($configExists || $installLockExists) {
        http_response_code(404);
        exit;
    }

    $relative = substr($path, strlen('/install/static/'));
    if (
        $relative === ''
        || str_contains($relative, '..')
        || preg_match('#^[A-Za-z0-9_./-]+$#', $relative) !== 1
    ) {
        http_response_code(404);
        exit;
    }

    $base = realpath($root . '/install/static');
    $file = realpath($root . '/install/static/' . $relative);

    if (
        $base === false
        || $file === false
        || !is_file($file)
        || !str_starts_with($file, $base . DIRECTORY_SEPARATOR)
    ) {
        http_response_code(404);
        exit;
    }

    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}
// ==================== 结束：安装器静态资源安全代理 ====================

// ==================== 开始：正式安装进度只读入口 ====================
if ($path === '/install/progress') {
    if (!is_file($installerProgress)) {
        http_response_code(404);
        exit;
    }
    require $installerProgress;
    exit;
}
// ==================== 结束：正式安装进度只读入口 ====================

// ==================== 开始：安装完成后一次性清理入口 ====================
if ($path === '/install/cleanup') {
    if (!$configExists || !$installLockExists || !is_file($installerCleanup)) {
        http_response_code(404);
        exit;
    }
    require $installerCleanup;
    exit;
}
// ==================== 结束：安装完成后一次性清理入口 ====================

// ==================== 开始：已安装硬锁 ====================
if ($configExists) {
    if ($path === '/install/' || str_starts_with($path, '/install/')) {
        // 没有 Session、Query 参数或完成页例外：已安装即永久退出 Installer。
        $redirect('/');
    }

    $app = require $root . '/app.php';
    $app->run();
    exit;
}
// ==================== 结束：已安装硬锁 ====================

// ==================== 开始：安装锁恢复态 ====================
if ($installLockExists) {
    $installationRecovery(
        "检测到 AqTide install.lock，但 aq-config.php 不存在。\n"
        . "为防止重复安装覆盖原有数据库，系统已锁定 Installer。\n"
        . "请从备份恢复 aq-config.php，或由管理员确认数据后进行人工恢复；不要重新安装。"
    );
}
// ==================== 结束：安装锁恢复态 ====================

// ==================== 开始：未安装强制分流 ====================
if (!is_file($installer)) {
    $installationRecovery('AqTide 尚未安装，并且 install 目录不存在。请恢复完整安装包后访问 /install/。');
}

if ($path === '/install/setup') {
    if (!is_file($setupConfig)) {
        http_response_code(404);
        exit;
    }
    require $setupConfig;
    exit;
}

if ($path !== '/install/') {
    $redirect('/install/');
}

require $installer;
// ==================== 结束：未安装强制分流 ====================
