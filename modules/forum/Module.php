<?php
declare(strict_types=1);

namespace AqTide\Modules\Forum;

use AqTide\Core\Application;
use AqTide\Core\Extension\Module as ModuleContract;
use AqTide\Core\Http\Response;

/**
 * AqTide 论坛官方模块入口。
 */
final class Module implements ModuleContract
{
    /**
     * @return array<string, mixed>
     */
    public static function info(): array
    {
        return [
            'id' => 'forum',
            'name' => 'AqTide Forum',
            'version' => '0.1.0',
            'requires' => '0.1.0',
            'core' => true,
        ];
    }

    public static function boot(Application $app): void
    {
        // ==================== 开始：论坛模块稳定服务注册 ====================
        $app->container()->singleton(
            ForumService::class,
            fn (): ForumService => new ForumService($app->database())
        );
        // ==================== 结束：论坛模块稳定服务注册 ====================

        // ===== 论坛模块路由注册：开始 =====
        $app->router()->get('/forum', static function () use ($app): Response {
            $context = $app->publicContext([
                'area' => 'forum',
                'title' => '论坛',
            ]);

            return Response::html(
                $app->template()->render('forum/index', $context)
            );
        }, 'forum.home');
        // ===== 论坛模块路由注册：结束 =====
    }
}
