<?php
declare(strict_types=1);

namespace AqTide\App\Api;

use AqTide\Core\Application;
use AqTide\Core\Http\Response;

/**
 * AqTide API Application。
 */
final class Api
{
    public static function register(Application $app): void
    {
        $app->router()->get('/api/v1/status', static function () use ($app): Response {
            return Response::json([
                'product' => 'AqTide',
                'version' => (string) $app->config()->get('app.version', '0.1.52'),
                'status' => 'ok',
            ]);
        }, 'api.status');
    }
}
