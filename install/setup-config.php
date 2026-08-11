<?php
declare(strict_types=1);

/**
 * AqTide 配置安装隔离入口。
 *
 * 参考成熟 CMS 的 setup-config 思路：最终配置写入不直接信任前端步骤，
 * 本入口会再次独立检查 aq-config.php 与 install.lock，然后才交给 Installer 执行。
 */

$root = dirname(__DIR__);

require_once $root . '/autoload.php';
require_once __DIR__ . '/include/install.php';
require_once __DIR__ . '/include/state.php';

aq_install_security_headers();
aq_install_enforce_request_size();

header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Robots-Tag: noindex, nofollow', true);

// ==================== 开始：配置隔离硬锁 ====================
try {
    aq_install_assert_installable($root);
} catch (RuntimeException $exception) {
    http_response_code(409);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $exception->getMessage();
    exit;
}
// ==================== 结束：配置隔离硬锁 ====================

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $locale = (string) ($_GET['locale'] ?? 'zh-CN');
    header('Location: ' . aq_install_url(6, $locale), true, 302);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

// 最终安装 POST 只允许在这里进入；先做跨站来源检查，index.php 内还会再次验证 CSRF 与来源。
aq_install_assert_same_origin_request();
$_GET['step'] = 7;
require __DIR__ . '/index.php';
