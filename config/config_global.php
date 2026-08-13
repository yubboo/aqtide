<?php

declare(strict_types=1);

/**
 * AqTide 全局产品配置。
 *
 * 这里只放产品级默认值；真实数据库账号、密码、安全密钥等站点实例数据必须放在 aq-config.php。
 */

return [
    // ==================== 开始：应用配置 ====================
    'app' => [
        'name' => 'AqTide',
        'version' => '0.1.45',
        'environment' => 'production',
        'debug' => false,
        'locale' => 'zh-CN',
        'fallback_locale' => 'en-US',
        'timezone' => 'Asia/Shanghai',
    ],
    // ==================== 结束：应用配置 ====================

    // ==================== 开始：数据库默认配置 ====================
    'database' => [
        'driver' => 'mysql',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => 'aq_',
    ],
    // ==================== 结束：数据库默认配置 ====================

    // ==================== 开始：主题与运行配置 ====================
    'theme' => [
        'active' => 'default',
    ],
    'runtime' => [
        'template_compiler_version' => '0.1',
    ],
    // ==================== 结束：主题与运行配置 ====================

    // ==================== 开始：AEC 扩展中心 ====================
    'extension_center' => [
        'url' => '',
        'public_key' => '',
        'key_id' => '',
    ],
    // ==================== 结束：AEC 扩展中心 ====================
];
