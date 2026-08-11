<?php
declare(strict_types=1);

namespace AqTide\Modules\Notification;

/**
 * AqTide 通知模块服务层起点。
 *
 * 0.1.0 先建立稳定业务边界，具体能力按后续版本递增实现。
 */
final class NotificationService
{
    public function moduleId(): string
    {
        return 'notification';
    }
}
