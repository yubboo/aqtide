<?php
declare(strict_types=1);

namespace AqTide\App\Admin;

use AqTide\Core\Application;
use AqTide\Core\Http\Request;
use AqTide\Core\Http\Response;

/**
 * AqTide 管理后台 Application 外壳。
 *
 * 主要职责：
 * - 注册后台登录、退出与控制台入口。
 * - 统一后台认证边界，不让各管理页面重复判断 Session。
 * - 组装安全 View Context，并保持 Admin 与业务 Module 解耦。
 *
 * 关联文件：
 * - /source/app/admin/AdminAuth.php
 * - /source/app/admin/Dashboard.php
 * - /extensions/themes/default/views/admin/login.php
 * - /extensions/themes/default/views/admin/index.php
 * - /extensions/themes/default/views/layouts/admin.php
 * - /public/static/css/admin.css
 * - /public/static/js/admin.js
 */
final class Admin
{
    public static function register(Application $app): void
    {
        $auth = new AdminAuth($app);
        $dashboard = new Dashboard($app);

        // ==================== 开始：后台登录 ====================
        $app->router()->get('/admin/login', static function () use ($app, $auth): Response {
            if ($auth->currentAdministrator() !== null) {
                return self::secure(Response::redirect($app->router()->url('admin.home')));
            }

            return self::loginPage($app);
        }, 'admin.login');

        $app->router()->post('/admin/login', static function (array $parameters, Request $request) use ($app, $auth): Response {
            unset($parameters);

            if (!$app->csrf()->verify(self::stringInput($request->post('_token')))) {
                return self::loginPage(
                    $app,
                    self::stringInput($request->post('login')),
                    $app->i18n()->text('admin.admin.login_csrf'),
                    403
                );
            }

            $login = trim(self::stringInput($request->post('login')));
            $password = self::stringInput($request->post('password'));
            $result = $auth->attempt($login, $password, $request);

            if ($result['ok']) {
                return self::secure(Response::redirect($app->router()->url('admin.home'), 303));
            }

            $message = $result['error'] === 'limited'
                ? $app->i18n()->text('admin.admin.login_limited')
                : $app->i18n()->text('admin.admin.login_invalid');

            return self::loginPage(
                $app,
                $login,
                $message,
                $result['error'] === 'limited' ? 429 : 422
            );
        });
        // ==================== 结束：后台登录 ====================

        // ==================== 开始：后台安全退出 ====================
        $app->router()->post('/admin/logout', static function (array $parameters, Request $request) use ($app, $auth): Response {
            unset($parameters);

            $administrator = $auth->currentAdministrator();
            if ($administrator === null) {
                return self::secure(Response::redirect($app->router()->url('admin.login'), 303));
            }

            if (!$app->csrf()->verify(self::stringInput($request->post('_token')))) {
                return self::secure(Response::html(
                    '<h1>403</h1><p>'
                    . htmlspecialchars($app->i18n()->text('admin.admin.login_csrf'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '</p>',
                    403
                ));
            }

            $auth->logout();

            return self::secure(Response::redirect($app->router()->url('admin.login'), 303));
        }, 'admin.logout');
        // ==================== 结束：后台安全退出 ====================

        // ==================== 开始：后台控制台 ====================
        $app->router()->get('/admin', static function () use ($app, $auth, $dashboard): Response {
            $administrator = $auth->currentAdministrator();
            if ($administrator === null) {
                return self::secure(Response::redirect($app->router()->url('admin.login')));
            }

            $html = $app->template()->render(
                'admin/index',
                $dashboard->context($administrator)
            );

            return self::secure(Response::html($html));
        }, 'admin.home');
        // ==================== 结束：后台控制台 ====================
    }

    private static function loginPage(
        Application $app,
        string $login = '',
        string $error = '',
        int $status = 200
    ): Response {
        $context = $app->publicContext([
            'area' => 'admin-login',
            'title' => $app->i18n()->text('admin.admin.login_title'),
            'admin' => [
                'authenticated' => false,
            ],
            'form' => [
                'login' => $login,
                'error' => $error,
            ],
        ]);

        return self::secure(Response::html($app->template()->render('admin/login', $context), $status));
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

    private static function stringInput(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
