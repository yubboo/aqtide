<?php
declare(strict_types=1);

namespace AqTide\App\Admin;

use AqTide\Core\Application;
use AqTide\Core\Http\Request;
use AqTide\Core\Http\Response;
use InvalidArgumentException;
use Throwable;

/**
 * Vue 后台的服务端入口。
 *
 * 主要职责：
 * - 注册可配置后台入口下的 SPA 壳、认证、会话恢复与业务 API。
 * - 在服务端执行 CSRF、登录限流和权限校验，前端不保存访问令牌。
 * - 向 Vue 提供 Dashboard、权限驱动菜单和 Settings Platform 数据。
 *
 * 关联文件：
 * - /source/app/admin/AdminAuth.php
 * - /source/app/admin/AdminSecurity.php
 * - /source/app/admin/AdminAccess.php
 * - /source/app/admin/AdminMenu.php
 * - /source/app/admin/Dashboard.php
 * - /source/core/setting/Settings.php
 * - /source/app/admin/views/app.php
 * - /source/app/admin/views/security.php
 * - /admin/src/main.js
 */
final class Admin
{
    public static function register(Application $app): void
    {
        $entryPath = self::entryPath($app);
        $auth = new AdminAuth($app);
        $security = new AdminSecurity($app);
        $access = new AdminAccess();
        $menu = new AdminMenu($app->i18n(), $access, $entryPath);
        $dashboard = new Dashboard($app);

        // ==================== 开始：后台安全入口 ====================
        $app->router()->post($entryPath . '/security/verify', static function (array $parameters, Request $request) use ($app, $security, $entryPath): Response {
            unset($parameters);
            $result = $security->issue($request);
            if (!$result['ok']) {
                $status = $result['error'] === 'limited' ? 429 : 403;

                return self::apiError(
                    $app,
                    $result['error'],
                    $app->i18n()->text($result['error'] === 'limited' ? 'admin.admin.security_limited' : 'admin.admin.login_csrf'),
                    $status
                );
            }

            $token = (string) ($result['token'] ?? '');
            if (!self::requestWantsJson($request)) {
                // 凭证由安全入口脚本写入当前标签页 sessionStorage，不再放入 URL，避免进入历史记录与 Referer。
                return self::secure(Response::redirect($app->router()->url('admin.login'), 303));
            }

            return self::api([
                'verified' => true,
                'token' => $token,
                'redirect' => $app->router()->url('admin.login'),
            ]);
        }, 'admin.security.verify');

        $app->router()->get($entryPath . '/security/session', static function (array $parameters, Request $request) use ($app, $auth, $security, $entryPath): Response {
            unset($parameters);
            $verified = $auth->currentAdministrator() !== null && $security->renewForAdministrator($request);
            if (!$verified) {
                $verified = $security->isTabVerified($request);
            }
            if (!$verified) {
                return self::securityRequired($app, $entryPath);
            }

            return self::api(['verified' => true]);
        }, 'admin.security.session');

        // 独立安全页只负责建立当前标签页凭证；后台壳始终稳定返回，避免刷新时出现“安全页 → 后台”的闪屏。
        $app->router()->get($entryPath . '/security', static function (array $parameters) use ($app, $entryPath): Response {
            unset($parameters);
            return self::securityPage($app, $entryPath);
        }, 'admin.security');
        $app->router()->get($entryPath . '/login', static function (array $parameters) use ($app, $entryPath): Response {
            unset($parameters);
            return self::spaPage($app, $entryPath);
        }, 'admin.login');
        $app->router()->get($entryPath, static function (array $parameters) use ($app, $entryPath): Response {
            unset($parameters);
            return self::spaPage($app, $entryPath);
        }, 'admin.home');
        $app->router()->get($entryPath . '/settings', static function (array $parameters) use ($app, $entryPath): Response {
            unset($parameters);
            return self::spaPage($app, $entryPath);
        }, 'admin.settings');

        // ==================== 结束：后台安全入口 ====================

        // 保留原始表单端点，避免已有书签或密码管理器提交后落入 404。
        $app->router()->post($entryPath . '/login', static function (array $parameters, Request $request) use ($app, $auth, $security): Response {
            unset($parameters);
            if (!$security->isTabVerified($request)) {
                return self::secure(Response::redirect($app->router()->url('admin.home'), 303));
            }
            if (!$app->csrf()->verify(self::stringInput($request->post('_token')))) {
                return self::secure(Response::redirect($app->router()->url('admin.login'), 303));
            }

            $result = $auth->attempt(
                trim(self::stringInput($request->post('login'))),
                self::stringInput($request->post('password')),
                $request
            );

            return self::secure(Response::redirect(
                $app->router()->url($result['ok'] ? 'admin.home' : 'admin.login'),
                303
            ));
        });

        $app->router()->post($entryPath . '/logout', static function (array $parameters, Request $request) use ($app, $auth, $security): Response {
            unset($parameters);
            if (!self::isSecuritySatisfied($security, $auth, $request)) {
                return self::apiError($app, 'security_required', $app->i18n()->text('admin.admin.security_required'), 403);
            }
            if ($auth->currentAdministrator() !== null && $app->csrf()->verify(self::stringInput($request->post('_token')))) {
                $auth->logout();
            }
            return self::secure(Response::redirect($app->router()->url('admin.login'), 303));
        }, 'admin.logout');

        // SPA 启动时恢复 Cookie Session；未登录也返回新的 CSRF 值供登录提交使用。
        $app->router()->get($entryPath . '/api/session', static function (array $parameters, Request $request) use ($app, $auth, $security, $access, $menu, $entryPath): Response {
            unset($parameters);
            if (!self::isSecuritySatisfied($security, $auth, $request)) {
                return self::securityRequired($app, $entryPath);
            }

            return self::api(self::sessionPayload($app, $auth, $access, $menu));
        }, 'admin.api.session');

        $app->router()->post($entryPath . '/api/login', static function (array $parameters, Request $request) use ($app, $auth, $security, $access, $menu, $entryPath): Response {
            unset($parameters);
            if (!$security->isTabVerified($request)) {
                return self::securityRequired($app, $entryPath);
            }
            if (!$app->csrf()->verify(self::stringInput($request->post('_token')))) {
                return self::apiError(
                    $app,
                    'csrf_invalid',
                    $app->i18n()->text('admin.admin.login_csrf'),
                    403
                );
            }

            $result = $auth->attempt(
                trim(self::stringInput($request->post('login'))),
                self::stringInput($request->post('password')),
                $request
            );
            if (!$result['ok']) {
                $limited = $result['error'] === 'limited';

                return self::apiError(
                    $app,
                    $limited ? 'login_limited' : 'login_invalid',
                    $app->i18n()->text($limited ? 'admin.admin.login_limited' : 'admin.admin.login_invalid'),
                    $limited ? 429 : 422
                );
            }

            return self::api(self::sessionPayload($app, $auth, $access, $menu));
        }, 'admin.api.login');

        $app->router()->post($entryPath . '/api/logout', static function (array $parameters, Request $request) use ($app, $auth, $security): Response {
            unset($parameters);
            if (!self::isSecuritySatisfied($security, $auth, $request)) {
                return self::apiError($app, 'security_required', $app->i18n()->text('admin.admin.security_required'), 403);
            }
            if ($auth->currentAdministrator() === null) {
                return self::apiError($app, 'unauthenticated', '登录状态已失效。', 401);
            }
            if (!$app->csrf()->verify(self::stringInput($request->post('_token')))) {
                return self::apiError($app, 'csrf_invalid', $app->i18n()->text('admin.admin.login_csrf'), 403);
            }

            $auth->logout();
            return self::api([
                'authenticated' => false,
                'csrf' => $app->csrf()->token(),
            ]);
        }, 'admin.api.logout');

        $app->router()->get($entryPath . '/api/dashboard', static function (array $parameters, Request $request) use ($app, $auth, $security, $access, $dashboard, $entryPath): Response {
            unset($parameters);
            if (!self::isSecuritySatisfied($security, $auth, $request)) {
                return self::securityRequired($app, $entryPath);
            }
            $permissions = self::authorize($app, $auth, $access, 'dashboard.view');
            if ($permissions instanceof Response) {
                return $permissions;
            }

            return self::api([
                'dashboard' => $dashboard->data(),
            ]);
        }, 'admin.api.dashboard');

        $app->router()->get($entryPath . '/api/settings', static function (array $parameters, Request $request) use ($app, $auth, $security, $access, $entryPath): Response {
            unset($parameters);
            if (!self::isSecuritySatisfied($security, $auth, $request)) {
                return self::securityRequired($app, $entryPath);
            }
            $permissions = self::authorize($app, $auth, $access, 'settings.view');
            if ($permissions instanceof Response) {
                return $permissions;
            }

            return self::api(self::settingsPayload($app));
        }, 'admin.api.settings');

        $app->router()->post($entryPath . '/api/settings', static function (array $parameters, Request $request) use ($app, $auth, $security, $access, $entryPath): Response {
            unset($parameters);
            if (!self::isSecuritySatisfied($security, $auth, $request)) {
                return self::securityRequired($app, $entryPath);
            }
            $permissions = self::authorize($app, $auth, $access, 'settings.update');
            if ($permissions instanceof Response) {
                return $permissions;
            }
            if (!$app->csrf()->verify(self::stringInput($request->post('_token')))) {
                return self::apiError($app, 'csrf_invalid', $app->i18n()->text('admin.admin.login_csrf'), 403);
            }

            $input = $request->post('settings', []);
            if (!is_array($input)) {
                return self::apiError($app, 'invalid_settings', '设置数据格式无效。', 422);
            }

            try {
                $values = $app->settings()->save($input);
                $app->i18n()->setLocale($values['site.locale']);
            } catch (InvalidArgumentException $exception) {
                return self::apiError($app, 'invalid_settings', $exception->getMessage(), 422);
            } catch (Throwable) {
                return self::apiError($app, 'settings_unavailable', '设置暂时无法保存，请稍后重试。', 503);
            }

            return self::api([
                'message' => $app->i18n()->text('admin.message.saved'),
                ...self::settingsPayload($app),
            ]);
        }, 'admin.api.settings.save');
    }

    private static function spaPage(Application $app, string $entryPath): Response
    {
        return self::secure(Response::html(self::renderSpaShell($app, $entryPath)));
    }

    private static function securityPage(Application $app, string $entryPath): Response
    {
        $view = __DIR__ . '/views/security.php';
        if (!is_file($view)) {
            throw new \RuntimeException('缺少后台安全入口页面：' . $view);
        }

        $locale = (string) $app->config()->get('app.locale', 'zh-CN');
        $siteName = (string) $app->config()->get('app.name', 'AqTide');
        $asset = $app->asset();
        $title = $app->i18n()->text('admin.admin.security_title');
        $securityDescription = $app->i18n()->text('admin.admin.security_description');
        $securityMessage = $app->i18n()->text('admin.admin.security_message');
        $securitySubmit = $app->i18n()->text('admin.admin.security_submit');
        $securityTransitionMessage = $app->i18n()->text('admin.admin.security_transition_message');
        $securityTransitionStatus = $app->i18n()->text('admin.admin.security_transition_status');
        $csrf = $app->csrf()->token();
        // ==================== 开始：安全入口主题资源 ====================
        $securityImageLight = $asset->url('image/admin/security-entry-light.png');
        $securityImageDark = $asset->url('image/admin/security-entry.png');
        $themeBootScript = $asset->url('js/theme/theme-boot.js');
        $themeModeScript = $asset->url('js/theme/theme-mode.js');
        $themeCssUrl = $app->themeAssets()->url(
            'css',
            'common',
            (string) $app->config()->get('theme.active', 'default')
        );
        // ==================== 结束：安全入口主题资源 ====================

        // ==================== 开始：复用前台公共头部 ====================
        $publicContext = $app->publicContext([
            'area' => 'admin-security',
            'title' => $title,
        ]);
        $publicHeader = $app->template()->render('common/header', $publicContext);
        // ==================== 结束：复用前台公共头部 ====================

        $securityEntryScript = $asset->url('admin/entry.js');

        ob_start();
        try {
            require $view;
            return self::secure(Response::html((string) ob_get_clean()));
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }

    /**
     * 渲染固定的核心后台壳，不经过前台主题的 Loader 或 AqTpl 主题继承链。
     *
     * 这样切换、停用甚至删除任意前台主题都不会影响唯一的 Vue 管理后台。
     */
    private static function renderSpaShell(Application $app, string $entryPath): string
    {
        $view = __DIR__ . '/views/app.php';
        if (!is_file($view)) {
            throw new \RuntimeException('缺少核心 Vue 后台壳：' . $view);
        }

        // View 仅接收已收敛的标量数据和 Core Asset 服务，不传入主题上下文或敏感会话数据。
        $locale = (string) $app->config()->get('app.locale', 'zh-CN');
        $siteName = (string) $app->config()->get('app.name', 'AqTide');
        $siteVersion = (string) $app->config()->get('app.version', '0.1.85');
        $title = $app->i18n()->text('admin.admin.title');
        $apiBase = $entryPath . '/api';
        $securityPath = $entryPath . '/security';
        $asset = $app->asset();

        ob_start();
        try {
            require $view;
            return (string) ob_get_clean();
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }

    /**
     * @return list<string>|Response
     */
    private static function authorize(
        Application $app,
        AdminAuth $auth,
        AdminAccess $access,
        string $permission
    ): array|Response {
        $administrator = $auth->currentAdministrator();
        if ($administrator === null) {
            return self::apiError($app, 'unauthenticated', '登录状态已失效。', 401);
        }

        $permissions = $access->permissions($administrator);
        if (!$access->allows($permissions, $permission)) {
            return self::apiError($app, 'forbidden', '当前账号没有访问此功能的权限。', 403);
        }

        return $permissions;
    }

    /**
     * @return array<string, mixed>
     */
    private static function sessionPayload(
        Application $app,
        AdminAuth $auth,
        AdminAccess $access,
        AdminMenu $menu
    ): array {
        $administrator = $auth->currentAdministrator();
        if ($administrator === null) {
            return [
                'authenticated' => false,
                'csrf' => $app->csrf()->token(),
            ];
        }

        $permissions = $access->permissions($administrator);

        return [
            'authenticated' => true,
            'user' => $administrator,
            'permissions' => $permissions,
            'menu' => $menu->visible($permissions),
            'csrf' => $app->csrf()->token(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function settingsPayload(Application $app): array
    {
        $fields = [];
        foreach ($app->settings()->fields() as $key => $field) {
            $label = match ($key) {
                'site.name' => $app->i18n()->text('admin.setting.site_name'),
                'site.url' => $app->i18n()->text('admin.setting.site_url'),
                'site.auth_footer_url' => $app->i18n()->text('admin.setting.site_auth_footer_url'),
                'site.locale' => $app->i18n()->text('admin.setting.site_locale'),
                default => $key,
            };
            $description = match ($key) {
                'site.name' => $app->i18n()->text('admin.setting.site_name_help'),
                'site.url' => $app->i18n()->text('admin.setting.site_url_help'),
                'site.auth_footer_url' => $app->i18n()->text('admin.setting.site_auth_footer_url_help'),
                'site.locale' => $app->i18n()->text('admin.setting.site_locale_help'),
                default => '',
            };
            $fields[] = [
                'key' => $key,
                'label' => $label,
                'description' => $description,
                ...$field,
            ];
        }

        return [
            'settings' => [
                'title' => $app->i18n()->text('admin.setting.title'),
                'description' => $app->i18n()->text('admin.setting.description'),
                'fields' => $fields,
                'values' => $app->settings()->values(),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function api(array $payload, int $status = 200): Response
    {
        return self::secure(Response::json($payload, $status));
    }

    private static function apiError(Application $app, string $error, string $message, int $status): Response
    {
        return self::api([
            'authenticated' => false,
            'error' => $error,
            'message' => $message,
            'csrf' => $app->csrf()->token(),
        ], $status);
    }

    /**
     * 读取并校验后台入口，避免配置值成为多段路径、控制字符或路由歧义。
     */
    private static function entryPath(Application $app): string
    {
        $entry = trim((string) $app->config()->get('admin.entry', 'aq-admin'), '/');

        if (preg_match('/^[a-z][a-z0-9-]{1,63}$/', $entry) !== 1) {
            $entry = 'aq-admin';
        }

        return '/' . $entry;
    }

    private static function secure(Response $response): Response
    {
        return $response->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
        ]);
    }

    private static function securityRequired(Application $app, string $entryPath): Response
    {
        return self::secure(Response::json([
            'authenticated' => false,
            'error' => 'security_required',
            'message' => $app->i18n()->text('admin.admin.security_required'),
            'entry' => $entryPath,
        ], 403));
    }

    /**
     * 后台 API 的安全边界：未登录时必须持有入口凭证，已登录管理员不再被入口凭证打断。
     * 入口页面本身仍由 isTabVerified 严格保护，因此新标签页/新窗口不会绕过安全入口。
     */
    private static function isSecuritySatisfied(AdminSecurity $security, AdminAuth $auth, Request $request): bool
    {
        $administrator = $auth->currentAdministrator();
        if ($administrator !== null) {
            $security->renewForAdministrator($request);

            return true;
        }

        return $security->isTabVerified($request);
    }

    private static function requestWantsJson(Request $request): bool
    {
        return str_contains(strtolower((string) $request->header('Accept', '')), 'application/json');
    }

    private static function stringInput(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
