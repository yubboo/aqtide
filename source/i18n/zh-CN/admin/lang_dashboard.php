<?php
declare(strict_types=1);

/**
 * AqTide 简体中文 admin 语言：lang_dashboard.php。
 *
 * 语言文件只返回纯数组，不执行数据库、IO 或业务逻辑。
 */
return [
    'title' => '控制台',
    'overview' => '系统概览',
    'system_ready' => 'AqTide 管理中心',
    'welcome' => '欢迎回来',
    'description' => '这里展示当前站点真实运行状态。管理能力会随 AqTide 模块逐步接入，不创建没有实际功能的空页面。',
    'users' => '用户',
    'registered_users' => '当前数据库用户总数',
    'runtime' => '当前 PHP Runtime',
    'database' => '数据库',
    'cache' => '缓存',
    'connected' => '连接正常',
    'available' => '读写正常',
    'unavailable' => '当前不可用',
    'runtime_capabilities' => '运行能力',
    'opcache_desc' => 'PHP 字节码缓存',
    'redis_desc' => '共享缓存与后续队列能力',
    'swoole_desc' => '可选高性能 Runtime，当前不会自动启用',
    'imagick_desc' => '高质量图片处理能力',
    'enabled' => '已启用',
    'installed' => '已安装',
    'not_enabled' => '未启用',
    'not_installed' => '未安装',
    'security_status' => '安全与存储',
    'install_directory' => 'Installer 目录',
    'install_directory_desc' => '正式站点安装完成后建议物理删除',
    'should_remove' => '建议删除',
    'removed' => '已移除',
    'storage_desc' => '运行目录写入状态',
    'writable' => '可写',
    'not_writable' => '不可写',
    'disk_free' => '磁盘可用空间',
    'disk_free_desc' => 'AqTide 根目录所在磁盘',
    'foundation_complete' => '后台基础能力已接入',
    'foundation_description' => '0.1.30 先完成管理员认证、统一 Session、CSRF、登录限流与真实 Dashboard；下一阶段再进入用户角色与权限。',
];
