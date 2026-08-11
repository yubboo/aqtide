<?php
declare(strict_types=1);

/**
 * AqTide English (US) admin language: lang_dashboard.php.
 *
 * Language files return plain arrays and contain no database, IO, or business logic.
 */
return [
    'title' => 'Dashboard',
    'overview' => 'System overview',
    'system_ready' => 'AqTide Administration',
    'welcome' => 'Welcome back',
    'description' => 'This page shows the real runtime state of the site. Management capabilities will appear as AqTide modules are implemented, without placeholder pages.',
    'users' => 'Users',
    'registered_users' => 'Total users in the current database',
    'runtime' => 'Current PHP runtime',
    'database' => 'Database',
    'cache' => 'Cache',
    'connected' => 'Connected',
    'available' => 'Read/write OK',
    'unavailable' => 'Unavailable',
    'runtime_capabilities' => 'Runtime capabilities',
    'opcache_desc' => 'PHP bytecode cache',
    'redis_desc' => 'Shared cache and future queue capability',
    'swoole_desc' => 'Optional high-performance runtime; not enabled automatically',
    'imagick_desc' => 'High-quality image processing',
    'enabled' => 'Enabled',
    'installed' => 'Installed',
    'not_enabled' => 'Not enabled',
    'not_installed' => 'Not installed',
    'security_status' => 'Security and storage',
    'install_directory' => 'Installer directory',
    'install_directory_desc' => 'Production sites should physically remove it after installation',
    'should_remove' => 'Remove recommended',
    'removed' => 'Removed',
    'storage_desc' => 'Runtime directory write status',
    'writable' => 'Writable',
    'not_writable' => 'Not writable',
    'disk_free' => 'Free disk space',
    'disk_free_desc' => 'Disk containing the AqTide root',
    'foundation_complete' => 'Administration foundation is connected',
    'foundation_description' => '0.1.30 adds administrator authentication, unified Session, CSRF, login rate limiting, and a real Dashboard. Roles and permissions come next.',
];
