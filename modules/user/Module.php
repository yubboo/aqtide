<?php
declare(strict_types=1);

namespace AqTide\Modules\User;

use AqTide\Core\Application;
use AqTide\Core\Extension\Module as ModuleContract;
use AqTide\Core\Http\Response;

/**
 * AqTide 用户中心官方模块入口。
 *
 * 主要职责：
 * - 注册用户模块稳定服务。
 * - 注册当前已经实现的用户中心入口。
 *
 * 关联文件：
 * - /modules/user/src/UserService.php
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
            'version' => '0.1.53',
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
        // ==================== 结束：用户模块稳定服务注册 ====================

        // ==================== 开始：用户中心模块路由注册 ====================
        $app->router()->get('/user', static function () use ($app): Response {
            $context = $app->publicContext([
                'area' => 'user',
                'title' => '用户中心',
            ]);

            return Response::html(
                $app->template()->render('user/index', $context)
            );
        }, 'user.home');
        // ==================== 结束：用户中心模块路由注册 ====================
    }
}
