<?php
declare(strict_types=1);

namespace AqTide\Core\Extension;

use AqTide\Core\Application;

/**
 * AqTide 官方业务模块统一契约。
 */
interface Module
{
    /**
     * 返回模块身份信息。
     *
     * @return array<string, mixed>
     */
    public static function info(): array;

    /**
     * 将模块路由、事件等注册到 Application。
     */
    public static function boot(Application $app): void;
}
