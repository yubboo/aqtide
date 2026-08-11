<?php

declare(strict_types=1);

/**
 * AqTide 缓存配置。
 */

return [
    // ==================== 开始：默认缓存驱动 ====================
    'cache' => [
        'driver' => 'file',
        'prefix' => 'aqtide:',
        'default_ttl' => 3600,
        'redis' => [
            'host' => '127.0.0.1',
            'port' => 6379,
            'database' => 0,
            'password' => null,
        ],
    ],
    // ==================== 结束：默认缓存驱动 ====================
];
