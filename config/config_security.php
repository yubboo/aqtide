<?php

declare(strict_types=1);

/**
 * AqTide 安全策略配置。
 */

return [
    // ==================== 开始：请求与会话安全 ====================
    'security' => [
        'csrf' => true,
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'rate_limit_per_minute' => 120,
        'admin' => [
            'entry_ip_limit' => 10,
            'entry_ip_window' => 600,
            'login_ip_limit' => 30,
            'login_ip_window' => 600,
            'login_account_limit' => 8,
            'login_account_window' => 300,
            'session_idle_timeout' => 7200,
            'session_absolute_timeout' => 43200,
        ],
        'user' => [
            'login_ip_limit' => 30,
            'login_ip_window' => 600,
            'login_account_limit' => 8,
            'login_account_window' => 300,
            'register_ip_limit' => 5,
            'register_ip_window' => 3600,
            'session_idle_timeout' => 7200,
            'session_absolute_timeout' => 43200,
        ],
        'upload_max_bytes' => 20 * 1024 * 1024,
        'upload_forbidden_extensions' => [
            'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        ],
    ],
    // ==================== 结束：请求与会话安全 ====================
];
