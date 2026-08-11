<?php
declare(strict_types=1);

namespace AqTide\Core\Session;

use AqTide\Core\Config;

/**
 * AqTide Session 统一访问器。
 *
 * 主要职责：
 * - 统一站点 Session Cookie 安全参数。
 * - 提供 Session 读取、写入、轮换与局部清理能力。
 * - 避免后台、前台、模块各自直接调用 session_start() 形成重复实现。
 */
final class Session
{
    public function __construct(private readonly Config $config)
    {
    }

    public function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        if (PHP_SAPI === 'cli') {
            if (!isset($_SESSION) || !is_array($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        // ==================== 开始：站点 Session 安全初始化 ====================
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', (bool) $this->config->get('security.cookie_httponly', true) ? '1' : '0');

        session_name('AQTIDE');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $this->secureCookie(),
            'httponly' => (bool) $this->config->get('security.cookie_httponly', true),
            'samesite' => $this->sameSite(),
        ]);
        session_start();
        // ==================== 结束：站点 Session 安全初始化 ====================
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function regenerate(bool $deleteOldSession = true): void
    {
        $this->start();
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id($deleteOldSession);
        }
    }

    private function secureCookie(): bool
    {
        if (!(bool) $this->config->get('security.cookie_secure', true)) {
            return false;
        }

        $siteUrl = trim((string) $this->config->get('site.url', ''));
        if ($siteUrl !== '') {
            return strtolower((string) parse_url($siteUrl, PHP_URL_SCHEME)) === 'https';
        }

        return isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    }

    private function sameSite(): string
    {
        $sameSite = ucfirst(strtolower((string) $this->config->get('security.cookie_samesite', 'Lax')));

        return in_array($sameSite, ['Lax', 'Strict', 'None'], true) ? $sameSite : 'Lax';
    }
}
