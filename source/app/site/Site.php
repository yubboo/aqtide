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
