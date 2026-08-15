<?php
declare(strict_types=1);

namespace AqTide\App\Site;

use AqTide\Core\Application;
use AqTide\Core\Http\Response;
use AqTide\Modules\Blog\BlogService;
use AqTide\Modules\Forum\ForumService;

/**
 * AqTide 前台 Site Application 注册器。
 */
final class Site
{
    public static function register(Application $app): void
    {
        // ===== Site 路由注册：开始 =====
        $app->router()->get('/__aqtide/theme/{theme}/static/{type}/{path...}', static function (array $parameters) use ($app): Response {
            $theme = (string) ($parameters['theme'] ?? '');
            $type = (string) ($parameters['type'] ?? '');
            $path = (string) ($parameters['path'] ?? '');
            $activeTheme = (string) $app->config()->get('theme.active', 'default');

            if ($theme !== $activeTheme || !in_array($type, ['images', 'fonts'], true)) {
                return Response::text('', 404);
            }

            try {
                return $app->themeAssets()->staticResponse($type, $path, $theme);
            } catch (\Throwable) {
                return Response::text('', 404);
            }
        });

        $app->router()->get('/__aqtide/theme/{theme}/{type}/{bundle}.{extension}', static function (array $parameters) use ($app): Response {
            $theme = (string) ($parameters['theme'] ?? '');
            $type = (string) ($parameters['type'] ?? '');
            $bundle = (string) ($parameters['bundle'] ?? '');
            $extension = (string) ($parameters['extension'] ?? '');
            $activeTheme = (string) $app->config()->get('theme.active', 'default');

            if ($theme !== $activeTheme || $extension !== $type || !in_array($type, ['css', 'js'], true)) {
                return Response::text('', 404);
            }

            try {
                return $app->themeAssets()->response($type, $bundle, $theme);
            } catch (\Throwable) {
                return Response::text('', 404);
            }
        });

        $app->router()->get('/', static function () use ($app): Response {
            // ==================== 开始：首页业务内容聚合 ====================
            $home = [
                'blog_posts' => [],
                'forum_threads' => [],
            ];

            try {
                $blog = $app->container()->get(BlogService::class);
                if ($blog instanceof BlogService) {
                    $home['blog_posts'] = $blog->latestPosts(6);
                }
            } catch (\Throwable) {
                // 数据表尚未安装或数据库暂时不可用时，首页仍渲染稳定空状态。
            }

            try {
                $forum = $app->container()->get(ForumService::class);
                if ($forum instanceof ForumService) {
                    $home['forum_threads'] = $forum->featuredThreads(6);
                }
            } catch (\Throwable) {
                // 数据表尚未安装或数据库暂时不可用时，首页仍渲染稳定空状态。
            }
            // ==================== 结束：首页业务内容聚合 ====================

            $context = $app->publicContext([
                'area' => 'site',
                'title' => 'AqTide',
                'home' => $home,
            ]);

            $html = $app->template()->render('site/index', $context);

            return Response::html($html);
        }, 'site.home');
        // ===== Site 路由注册：结束 =====
    }
}
