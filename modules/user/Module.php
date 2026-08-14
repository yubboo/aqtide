<?php
declare(strict_types=1);

namespace AqTide\Modules\User;

use AqTide\Core\Application;
use AqTide\Core\Extension\Module as ModuleContract;
use AqTide\Core\Http\Request;
use AqTide\Core\Http\Response;

/**
 * AqTide 用户中心官方模块入口。
 *
 * 主要职责：
 * - 注册用户模块稳定服务。
 * - 注册前台登录、注册、退出和用户中心入口。
 * - 通过 public.context Hook 将统一用户状态提供给主题；管理员只是拥有管理组能力的用户。
 *
 * 关联文件：
 * - /modules/user/src/UserService.php
 * - /modules/user/src/UserAuth.php
 * - /modules/user/schema.php
 * - /source/app/admin/AdminAuth.php
 */
final class Module implements ModuleContract
{
    /**
     * @return array<string, mixed>
     */
    public static function info(): array
    {
        return [
            'id' => 'user',
            'name' => 'AqTide User',
            'version' => '0.1.69',
            'requires' => '0.1.0',
            'core' => true,
        ];
    }

    public static function boot(Application $app): void
    {
        // ==================== 开始：用户模块稳定服务注册 ====================
        $app->container()->singleton(
            UserService::class,
            fn (): UserService => new UserService($app->database())
        );
        $app->container()->singleton(
            UserAuth::class,
            fn (): UserAuth => new UserAuth($app)
        );
        $auth = $app->container()->get(UserAuth::class);
        if (!$auth instanceof UserAuth) {
            throw new \RuntimeException('用户认证服务注册无效。');
        }
        // ==================== 结束：用户模块稳定服务注册 ====================

        // ==================== 开始：前台用户上下文 ====================
        $app->events()->listen('public.context', static function (array $context) use ($app, $auth): array {
            $user = $auth->currentUser();
            if ($user === null) {
                return $context;
            }

            $service = $app->container()->get(UserService::class);
            $canAccessAdmin = $service instanceof UserService && $service->canAccessAdministration($user);
            $context['user'] = [
                'logged_in' => true,
                'name' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role'],
                'role_label' => $app->i18n()->text('user.role.' . $user['role']),
                'can_access_admin' => $canAccessAdmin,
                'can_reply' => true,
                'logout_route' => 'user.logout',
            ];

            return $context;
        });
        // ==================== 结束：前台用户上下文 ====================

        // ==================== 开始：用户中心与前台认证路由 ====================
        $app->router()->get('/user', static function () use ($app): Response {
            $context = $app->publicContext([
                'area' => 'user',
                'title' => '用户中心',
            ]);

            return Response::html($app->template()->render('user/index', $context));
        }, 'user.home');

        $app->router()->get('/user/login', static function () use ($app, $auth): Response {
            if ($auth->currentUser() !== null) {
                return Response::redirect($app->router()->url('user.home'), 303);
            }

            return self::authPage($app, 'login');
        }, 'user.login');

        $app->router()->post('/user/login', static function (array $parameters, Request $request) use ($app, $auth): Response {
            unset($parameters);
            if (!$app->csrf()->verify(self::stringInput($request->post('_token')))) {
                return self::authPage($app, 'login', 'csrf');
            }

            $login = trim(self::stringInput($request->post('login')));
            $result = $auth->attempt($login, self::stringInput($request->post('password')), $request);
            if (!$result['ok']) {
                return self::authPage($app, 'login', $result['error'], ['login' => $login]);
            }

            return Response::redirect($app->router()->url('user.home'), 303);
        }, 'user.login.submit');

        $app->router()->get('/user/register', static function () use ($app, $auth): Response {
            if ($auth->currentUser() !== null) {
                return Response::redirect($app->router()->url('user.home'), 303);
            }

            return self::authPage($app, 'register');
        }, 'user.register');

        $app->router()->post('/user/register', static function (array $parameters, Request $request) use ($app, $auth): Response {
            unset($parameters);
            $values = [
                'username' => trim(self::stringInput($request->post('username'))),
                'email' => trim(self::stringInput($request->post('email'))),
            ];
            if (!$app->csrf()->verify(self::stringInput($request->post('_token')))) {
                return self::authPage($app, 'register', 'csrf', $values);
            }

            $result = $auth->registerMember(
                $values['username'],
                $values['email'],
                self::stringInput($request->post('password')),
                self::stringInput($request->post('password_confirmation')),
                $request
            );
            if (!$result['ok']) {
                return self::authPage($app, 'register', $result['error'], $values);
            }

            return Response::redirect($app->router()->url('user.home'), 303);
        }, 'user.register.submit');

        $app->router()->post('/user/logout', static function (array $parameters, Request $request) use ($app, $auth): Response {
            unset($parameters);
            if ($app->csrf()->verify(self::stringInput($request->post('_token')))) {
                $auth->logout();
            }

            return Response::redirect($app->router()->url('user.login'), 303);
        }, 'user.logout');
        // ==================== 结束：用户中心与前台认证路由 ====================
    }

    private static function authPage(Application $app, string $mode, string $error = '', array $values = []): Response
    {
        $context = $app->publicContext([
            'area' => 'user',
            'title' => $mode === 'register' ? '注册' : '登录',
            'auth_mode' => $mode,
            'auth_error' => $error === '' ? '' : $app->i18n()->text('user.auth_error.' . $error),
            'auth_login' => (string) ($values['login'] ?? ''),
            'auth_username' => (string) ($values['username'] ?? ''),
            'auth_email' => (string) ($values['email'] ?? ''),
        ]);

        return Response::html($app->template()->render('user/auth', $context));
    }

    private static function stringInput(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
