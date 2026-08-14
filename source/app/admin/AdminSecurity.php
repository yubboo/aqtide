<?php
declare(strict_types=1);

namespace AqTide\App\Admin;

use AqTide\Core\Application;
use AqTide\Core\Http\Request;

/**
 * AqTide admin entry security.
 *
 * 主要职责：
 * - 管理后台按标签页隔离的安全入口凭证。
 *
 * Responsibilities:
 * - Issue a short-lived, per-tab entry token after CSRF verification.
 * - Validate the token on page bridges and provide silent renewal for an already authenticated admin tab.
 * - Keep the future dedicated-key check at the same server-side boundary.
 *
 * Related files:
 * 关联文件：
 * - /source/app/admin/Admin.php
 * - /source/app/admin/views/security.php
 * - /admin/src/security/entry.js
 */
final class AdminSecurity
{
    private const SESSION_KEY = '_aqtide_admin_security_entry';
    private const TOKEN_HEADER = 'X-AqTide-Admin-Entry';
    private const TOKEN_QUERY = 'entry';
    // Keep the per-tab entry trusted for five minutes; account logout does not revoke it.
    private const TOKEN_TTL = 300;
    private const MAX_TABS = 12;

    public function __construct(private readonly Application $app)
    {
    }

    /**
     * @return array{ok:bool,token?:string,error:string}
     */
    public function issue(Request $request): array
    {
        if (!$this->app->csrf()->verify($this->stringInput($request->post('_token')))) {
            return ['ok' => false, 'error' => 'csrf_invalid'];
        }

        $ip = $request->ip() !== '' ? $request->ip() : 'unknown';
        $window = max(60, (int) $this->app->config()->get('security.admin.entry_ip_window', 600));
        $limit = max(1, (int) $this->app->config()->get('security.admin.entry_ip_limit', 10));
        if (!$this->app->rateLimiter()->allow('admin-entry:ip:' . $ip, $limit, $window)) {
            return ['ok' => false, 'error' => 'limited'];
        }

        $token = bin2hex(random_bytes(32));
        $now = time();
        $this->app->session()->regenerate(true);

        $tabs = $this->activeTabs();
        $tabs[$this->digest($token)] = [
            'issued_at' => $now,
            'last_seen_at' => $now,
        ];
        $this->app->session()->set(self::SESSION_KEY, [
            'verified_at' => $now,
            'method' => 'tab-entry',
            'tabs' => $this->limitTabs($tabs),
        ]);

        return ['ok' => true, 'token' => $token, 'error' => ''];
    }

    public function isTabVerified(Request $request, bool $allowQueryToken = false): bool
    {
        $token = $this->requestToken($request, $allowQueryToken);
        if ($token === '') {
            return false;
        }

        $digest = $this->digest($token);
        $tabs = $this->activeTabs();
        if (!isset($tabs[$digest])) {
            return false;
        }

        $now = time();
        $lastSeenAt = (int) ($tabs[$digest]['last_seen_at'] ?? 0);
        if (($now - $lastSeenAt) >= 60) {
            $tabs[$digest]['last_seen_at'] = $now;
            $state = $this->state();
            $state['tabs'] = $tabs;
            $state['verified_at'] = $now;
            $this->app->session()->set(self::SESSION_KEY, $state);
        }

        return true;
    }

    /**
     * Kept for callers that only need to know whether this Session has any active tab.
     */
    public function isVerified(): bool
    {
        return $this->activeTabs() !== [];
    }

    /**
     * 允许已经完成管理员登录的当前标签页静默续期入口凭证。
     *
     * 页面入口仍然要求标签页凭证；后台 API 则以管理员 Session 为主要认证边界。
     * 这样后台运行超过五分钟时可以无感续期，不会在修改设置等操作中弹回安全页。
     */
    public function renewForAdministrator(Request $request): bool
    {
        $token = $this->requestToken($request, false);
        if ($token === '') {
            return false;
        }

        $state = $this->state();
        $tabs = $state['tabs'] ?? [];
        if (!is_array($tabs)) {
            return false;
        }

        $digest = $this->digest($token);
        if (!isset($tabs[$digest]) || !is_array($tabs[$digest])) {
            return false;
        }

        $now = time();
        $tabs[$digest] = [
            'issued_at' => $now,
            'last_seen_at' => $now,
        ];
        $state['tabs'] = $this->limitTabs($tabs);
        $state['verified_at'] = $now;
        $this->app->session()->set(self::SESSION_KEY, $state);

        return true;
    }

    public function clear(): void
    {
        $this->app->session()->remove(self::SESSION_KEY);
    }

    /**
     * @return array<string, array{issued_at:int,last_seen_at:int}>
     */
    private function activeTabs(): array
    {
        $state = $this->state();
        $tabs = $state['tabs'] ?? [];
        if (!is_array($tabs)) {
            return [];
        }

        $now = time();
        $changed = false;
        foreach ($tabs as $digest => $tab) {
            if (!is_array($tab) || ($now - (int) ($tab['issued_at'] ?? 0)) > self::TOKEN_TTL) {
                unset($tabs[$digest]);
                $changed = true;
            }
        }

        if ($changed) {
            if ($tabs === []) {
                $this->clear();
            } else {
                $state['tabs'] = $tabs;
                $this->app->session()->set(self::SESSION_KEY, $state);
            }
        }

        return $tabs;
    }

    /**
     * @return array<string, mixed>
     */
    private function state(): array
    {
        $state = $this->app->session()->get(self::SESSION_KEY);

        return is_array($state) ? $state : [];
    }

    /**
     * @param array<string, array{issued_at:int,last_seen_at:int}> $tabs
     * @return array<string, array{issued_at:int,last_seen_at:int}>
     */
    private function limitTabs(array $tabs): array
    {
        uasort($tabs, static function (array $left, array $right): int {
            return ((int) ($right['last_seen_at'] ?? 0)) <=> ((int) ($left['last_seen_at'] ?? 0));
        });

        return array_slice($tabs, 0, self::MAX_TABS, true);
    }

    private function requestToken(Request $request, bool $allowQueryToken): string
    {
        $headerToken = trim((string) $request->header(self::TOKEN_HEADER, ''));
        if ($headerToken !== '') {
            return $headerToken;
        }

        if ($allowQueryToken) {
            return trim($this->stringInput($request->query(self::TOKEN_QUERY)));
        }

        return '';
    }

    private function digest(string $token): string
    {
        return hash('sha256', $token);
    }

    private function stringInput(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
