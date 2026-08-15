<?php
declare(strict_types=1);

namespace AqTide\Modules\User;

use AqTide\Core\Application;
use AqTide\Core\Http\Request;
use AqTide\Core\Security\Validator;
use Throwable;

/**
 * AqTide 前台用户认证服务。
 *
 * 主要职责：
 * - 管理前台用户登录、注册、退出和统一用户 Session。
 * - 对登录与注册执行统一限流，并把注册角色固定为 member。
 * - 不参与后台管理组授权；后台权限仍由 AdminAuth + UserService 单独校验。
 *
 * 关联文件：
 * - /modules/user/src/UserService.php
 * - /modules/user/Module.php
 * - /source/app/admin/AdminAuth.php
 */
final class UserAuth
{
    private const SESSION_KEY = '_aq_user';
    private const LEGACY_ADMIN_SESSION_KEY = '_aq_admin';

    private const DUMMY_PASSWORD_HASH = '$2y$12$qRs4.yMVfoBTXQZyzr1RweL2bO56Vp.DgkRmpja9Obl/jo5feJkx.';

    private readonly Validator $validator;

    public function __construct(private readonly Application $app)
    {
        $this->validator = new Validator();
    }

    /**
     * @return array{ok:bool,error:string}
     */
    public function attempt(string $login, string $password, Request $request): array
    {
        $login = trim($login);
        if ($login === '' || mb_strlen($login, 'UTF-8') > 191 || $password === '' || mb_strlen($password, 'UTF-8') > 128) {
            return ['ok' => false, 'error' => 'invalid'];
        }

        $ip = $request->ip() !== '' ? $request->ip() : 'unknown';
        $ipWindow = max(60, (int) $this->app->config()->get('security.user.login_ip_window', 600));
        $ipLimit = max(1, (int) $this->app->config()->get('security.user.login_ip_limit', 30));
        $accountWindow = max(60, (int) $this->app->config()->get('security.user.login_account_window', 300));
        $accountLimit = max(1, (int) $this->app->config()->get('security.user.login_account_limit', 8));
        $ipKey = 'user-login:ip:' . $ip;
        $accountKey = 'user-login:account-ip:' . hash('sha256', mb_strtolower($login, 'UTF-8') . '|' . $ip);

        if (!$this->app->rateLimiter()->allow($ipKey, $ipLimit, $ipWindow)
            || !$this->app->rateLimiter()->allow($accountKey, $accountLimit, $accountWindow)) {
            return ['ok' => false, 'error' => 'limited'];
        }

        $user = $this->users()->findByLogin($login);
        if ($user === null) {
            password_verify($password, self::DUMMY_PASSWORD_HASH);
            return ['ok' => false, 'error' => 'invalid'];
        }

        if (!$this->users()->verifyPassword($user, $password) || ($user['status'] ?? null) !== 'active') {
            return ['ok' => false, 'error' => 'invalid'];
        }

        $this->startSession((int) ($user['id'] ?? 0));
        $this->app->rateLimiter()->reset($ipKey, $ipWindow);
        $this->app->rateLimiter()->reset($accountKey, $accountWindow);

        return ['ok' => true, 'error' => ''];
    }

    /**
     * 前台注册只创建普通会员，调用方不能传入角色或管理员标记。
     *
     * @return array{ok:bool,error:string}
     */
    public function registerMember(
        string $username,
        string $email,
        string $password,
        string $confirmation,
        Request $request
    ): array {
        $username = trim($username);
        $email = trim($email);
        if (preg_match('/^[\p{L}\p{N}_-]{2,64}$/u', $username) !== 1) {
            return ['ok' => false, 'error' => 'username_invalid'];
        }
        if (!$this->validator->email($email)) {
            return ['ok' => false, 'error' => 'email_invalid'];
        }
        if ($password === '' || mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 128) {
            return ['ok' => false, 'error' => 'password_invalid'];
        }
        if (!hash_equals($password, $confirmation)) {
            return ['ok' => false, 'error' => 'password_mismatch'];
        }

        $ip = $request->ip() !== '' ? $request->ip() : 'unknown';
        $window = max(60, (int) $this->app->config()->get('security.user.register_ip_window', 3600));
        $limit = max(1, (int) $this->app->config()->get('security.user.register_ip_limit', 5));
        $key = 'user-register:ip:' . $ip;
        if (!$this->app->rateLimiter()->allow($key, $limit, $window)) {
            return ['ok' => false, 'error' => 'limited'];
        }

        if ($this->users()->findByLogin($username) !== null || $this->users()->findByLogin($email) !== null) {
            return ['ok' => false, 'error' => 'exists'];
        }

        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            if (!is_string($hash) || $hash === '') {
                return ['ok' => false, 'error' => 'unavailable'];
            }

            $user = $this->users()->createMember($username, $email, $hash);
        } catch (Throwable) {
            return ['ok' => false, 'error' => 'unavailable'];
        }

        if ($user === null || (int) ($user['id'] ?? 0) < 1 || ($user['role'] ?? null) !== 'member') {
            return ['ok' => false, 'error' => 'unavailable'];
        }

        $this->startSession((int) $user['id']);

        return ['ok' => true, 'error' => ''];
    }

    /**
     * @return array{id:int,username:string,email:string,role:string,status:string}|null
     */
    public function currentUser(): ?array
    {
        $state = $this->sessionState();
        if (!is_array($state)) {
            return null;
        }

        $userId = (int) ($state['user_id'] ?? 0);
        $loginAt = (int) ($state['login_at'] ?? 0);
        $lastSeenAt = (int) ($state['last_seen_at'] ?? 0);
        $now = time();
        $idleTimeout = max(300, (int) $this->app->config()->get('security.user.session_idle_timeout', 7200));
        $absoluteTimeout = max($idleTimeout, (int) $this->app->config()->get('security.user.session_absolute_timeout', 43200));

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
        if ($user === null || ($user['status'] ?? null) !== 'active') {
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
            'role' => (string) ($user['role'] ?? 'member'),
            'status' => (string) ($user['status'] ?? 'active'),
        ];
    }

    public function logout(): void
    {
        $this->clearSession();
        $this->app->session()->regenerate(true);
        $this->app->csrf()->rotate();
    }

    private function startSession(int $userId): void
    {
        if ($userId < 1) {
            throw new \RuntimeException('前台用户 ID 无效。');
        }

        $this->app->session()->regenerate(true);
        $now = time();
        $this->app->session()->set(self::SESSION_KEY, [
            'user_id' => $userId,
            'login_at' => $now,
            'last_seen_at' => $now,
        ]);
        $this->app->session()->remove(self::LEGACY_ADMIN_SESSION_KEY);
        $this->app->csrf()->rotate();
    }

    private function clearSession(): void
    {
        $this->app->session()->remove(self::SESSION_KEY);
        $this->app->session()->remove(self::LEGACY_ADMIN_SESSION_KEY);
    }

    /**
     * 兼容历史后台登录态，确保升级后管理员仍作为同一个前台用户存在。
     *
     * @return array<string, mixed>|null
     */
    private function sessionState(): ?array
    {
        $state = $this->app->session()->get(self::SESSION_KEY);
        if (is_array($state)) {
            return $state;
        }

        $legacy = $this->app->session()->get(self::LEGACY_ADMIN_SESSION_KEY);
        if (!is_array($legacy)) {
            return null;
        }

        $this->app->session()->set(self::SESSION_KEY, $legacy);
        $this->app->session()->remove(self::LEGACY_ADMIN_SESSION_KEY);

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
