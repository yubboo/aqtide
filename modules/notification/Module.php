<?php
declare(strict_types=1);

namespace AqTide\Modules\Notification;

use AqTide\Core\Application;
use AqTide\Core\Extension\Module as ModuleContract;
use AqTide\Core\Http\Response;

/**
 * AqTide 通知官方模块入口。
 */
final class Module implements ModuleContract
{
    /**
     * @return array<string, mixed>
     */
    public static function info(): array
    {
        return [
            'id' => 'notification',
            'name' => 'AqTide Notification',
            'version' => '0.1.0',
            'requires' => '0.1.0',
            'core' => true,
        ];
    }

    public static function boot(Application $app): void
    {
        // 0.1.0 暂无公开路由，仅注册模块边界。
    }
}
