<?php
declare(strict_types=1);

namespace AqTide\App\Admin;

use AqTide\Core\Application;
use AqTide\Core\Http\Request;
use AqTide\Modules\User\UserService;

/**
 * AqTide 管理后台认证。
 *
 * 主要职责：
 * - 管理员登录与安全退出。
 * - 复用前台用户 Session，提供管理员身份与超时检查。
 * - 管理员登录限流与统一失败提示。
 * - 始终通过 User Module 获取用户身份，不在 Admin 内重复访问 users 表。
 *
 * 关联文件：
 * - /source/app/admin/Admin.php
 * - /modules/user/src/UserService.php
 * - /modules/user/src/UserAuth.php
 * - /source/core/session/Session.php
 * - /source/core/security/RateLimiter.php
 */
final class AdminAuth
{
    // 后台管理员与前台用户共享同一登录态；角色只决定管理能力，不再创建第二个用户。
    private const SESSION_KEY = '_aq_user';
    private const LEGACY_SESSION_KEY = '_aq_admin';

    /**
     * 不存在账号时仍执行一次密码哈希校验，减少账号枚举的明显时间差。
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$qRs4.yMVfoBTXQZyzr1RweL2bO56Vp.DgkRmpja9Obl/jo5feJkx.';

    public function __construct(private readonly Application $app)
    {
    }

    /**
     * 尝试管理员登录。
     *
     * @return array{ok:bool,error:string}
     */
    public function attempt(string $login, string $password, Request $request): array
    {
        // ==================== 开始：登录输入与限流 ====================
        $login = trim($login);
        if ($login === '' || mb_strlen($login, 'UTF-8') > 191 || $password === '' || mb_strlen($password, 'UTF-8') > 128) {
            return ['ok' => false, 'error' => 'invalid'];
        }

        $ip = $request->ip() !== '' ? $request->ip() : 'unknown';
        $ipWindow = max(60, (int) $this->app->config()->get('security.admin.login_ip_window', 600));
        $ipLimit = max(1, (int) $this->app->config()->get('security.admin.login_ip_limit', 30));
        $accountWindow = max(60, (int) $this->app->config()->get('security.admin.login_account_window', 300));
        $accountLimit = max(1, (int) $this->app->config()->get('security.admin.login_account_limit', 8));

        $ipKey = 'admin-login:ip:' . $ip;
        $accountKey = 'admin-login:account-ip:' . hash('sha256', mb_strtolower($login, 'UTF-8') . '|' . $ip);

        if (!$this->app->rateLimiter()->allow($ipKey, $ipLimit, $ipWindow)) {
            return ['ok' => false, 'error' => 'limited'];
        }
        if (!$this->app->rateLimiter()->allow($accountKey, $accountLimit, $accountWindow)) {
            return ['ok' => false, 'error' => 'limited'];
        }
        // ==================== 结束：登录输入与限流 ====================

        // ==================== 开始：管理员凭据验证 ====================
        $user = $this->users()->findByLogin($login);
        if ($user === null) {
            password_verify($password, self::DUMMY_PASSWORD_HASH);
            return ['ok' => false, 'error' => 'invalid'];
        }

        if (!$this->users()->verifyPassword($user, $password) || !$this->users()->canAccessAdministration($user)) {
            return ['ok' => false, 'error' => 'invalid'];
        }

        $userId = (int) ($user['id'] ?? 0);
        $passwordHash = (string) ($user['password_hash'] ?? '');
        if ($userId < 1 || $passwordHash === '') {
            return ['ok' => false, 'error' => 'invalid'];
        }

        $this->users()->refreshPasswordHash($userId, $password, $passwordHash);
        $this->startSession($userId);
        $this->app->csrf()->rotate();

        $this->app->rateLimiter()->reset($ipKey, $ipWindow);
        $this->app->rateLimiter()->reset($accountKey, $accountWindow);

        return ['ok' => true, 'error' => ''];
        // ==================== 结束：管理员凭据验证 ====================
    }

    /**
     * 返回当前有效管理员；无效、停用或超时统一返回 null。
     *
     * @return array{id:int,username:string,email:string,role:string}|null
     */
    public function currentAdministrator(): ?array
    {
        // ==================== 开始：管理员 Session 验证 ====================
        $state = $this->sessionState();
        if (!is_array($state)) {
            return null;
        }

        $userId = (int) ($state['user_id'] ?? 0);
        $loginAt = (int) ($state['login_at'] ?? 0);
        $lastSeenAt = (int) ($state['last_seen_at'] ?? 0);
        $now = time();

        $idleTimeout = max(300, (int) $this->app->config()->get('security.admin.session_idle_timeout', 7200));
        $absoluteTimeout = max($idleTimeout, (int) $this->app->config()->get('security.admin.session_absolute_timeout', 43200));

        if (
            $userId < 1
            || $loginAt < 1
            || $lastSeenAt < 1
            || ($now - $lastSeenAt) > $idleTimeout
            || ($now - $loginAt) > $absoluteTimeout
        ) {
            $this->clearSession();
            return null;
        }

        $user = $this->users()->findById($userId);
        if ($user === null || !$this->users()->canAccessAdministration($user)) {
            $this->clearSession();
            return null;
        }

        if (($now - $lastSeenAt) >= 60) {
            $state['last_seen_at'] = $now;
            $this->app->session()->set(self::SESSION_KEY, $state);
        }

        return [
            'id' => $userId,
            'username' => (string) ($user['username'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'role' => (string) ($user['role'] ?? ''),
        ];
        // ==================== 结束：管理员 Session 验证 ====================
    }

    public function logout(): void
    {
        // ==================== 开始：管理员安全退出 ====================
        $this->clearSession();
        $this->app->session()->regenerate(true);
        $this->app->csrf()->rotate();
        // ==================== 结束：管理员安全退出 ====================
    }

    private function clearSession(): void
    {
        $this->app->session()->remove(self::SESSION_KEY);
        $this->app->session()->remove(self::LEGACY_SESSION_KEY);
    }

    private function startSession(int $userId): void
    {
        $this->app->session()->regenerate(true);
        $now = time();
        $this->app->session()->set(self::SESSION_KEY, [
            'user_id' => $userId,
            'login_at' => $now,
            'last_seen_at' => $now,
        ]);
        $this->app->session()->remove(self::LEGACY_SESSION_KEY);
    }

    /**
     * 兼容 0.1.61 及更早版本的后台 Session，并在第一次访问时迁移到统一用户 Session。
     *
     * @return array<string, mixed>|null
     */
    private function sessionState(): ?array
    {
        $state = $this->app->session()->get(self::SESSION_KEY);
        if (is_array($state)) {
            return $state;
        }

        $legacy = $this->app->session()->get(self::LEGACY_SESSION_KEY);
        if (!is_array($legacy)) {
            return null;
        }

        $this->app->session()->set(self::SESSION_KEY, $legacy);
        $this->app->session()->remove(self::LEGACY_SESSION_KEY);

        return $legacy;
    }

    private function users(): UserService
    {
        $service = $this->app->container()->get(UserService::class);
        if (!$service instanceof UserService) {
            throw new \RuntimeException('用户模块服务注册无效。');
        }

        return $service;
    }
}
