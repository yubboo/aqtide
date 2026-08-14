<?php
declare(strict_types=1);

namespace AqTide\App\Site;

use AqTide\Core\Application;
use AqTide\Core\Http\Response;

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
            $context = $app->publicContext([
                'area' => 'site',
                'title' => 'AqTide',
            ]);

            $html = $app->template()->render('site/index', $context);

            return Response::html($html);
        }, 'site.home');
        // ===== Site 路由注册：结束 =====
    }
}
