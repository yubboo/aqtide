<?php
declare(strict_types=1);

namespace AqTide\Modules\Blog;

use AqTide\Core\Application;
use AqTide\Core\Extension\Module as ModuleContract;
use AqTide\Core\Http\Response;

/**
 * AqTide 博客官方模块入口。
 */
final class Module implements ModuleContract
{
    /**
     * @return array<string, mixed>
     */
    public static function info(): array
    {
        return [
            'id' => 'blog',
            'name' => 'AqTide Blog',
            'version' => '0.1.0',
            'requires' => '0.1.0',
            'core' => true,
        ];
    }

    public static function boot(Application $app): void
    {
        // ==================== 开始：博客模块稳定服务注册 ====================
        $app->container()->singleton(
            BlogService::class,
            fn (): BlogService => new BlogService($app->database())
        );
        // ==================== 结束：博客模块稳定服务注册 ====================

        // ===== 博客模块路由注册：开始 =====
        $app->router()->get('/blog', static function () use ($app): Response {
            $context = $app->publicContext([
                'area' => 'blog',
                'title' => '博客',
            ]);

            return Response::html(
                $app->template()->render('blog/index', $context)
            );
        }, 'blog.home');
        // ===== 博客模块路由注册：结束 =====
    }
}
