<?php
declare(strict_types=1);

namespace AqTide\Modules\Ai;

use AqTide\Core\Application;
use AqTide\Core\Extension\Module as ModuleContract;
use AqTide\Core\Http\Response;

/**
 * AqTide AI官方模块入口。
 */
final class Module implements ModuleContract
{
    /**
     * @return array<string, mixed>
     */
    public static function info(): array
    {
        return [
            'id' => 'ai',
            'name' => 'AqTide AI',
            'version' => '0.1.0',
            'requires' => '0.1.0',
            'core' => true,
        ];
    }

    public static function boot(Application $app): void
    {
        // ===== AI模块路由注册：开始 =====
        $app->router()->get('/ai', static function () use ($app): Response {
            $context = $app->publicContext([
                'area' => 'ai',
                'title' => 'AI',
            ]);

            return Response::html(
                $app->template()->render('ai/index', $context)
            );
        }, 'ai.home');
        // ===== AI模块路由注册：结束 =====
    }
}
