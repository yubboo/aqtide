<?php
declare(strict_types=1);

/**
 * AqTide 媒体模块数据库 Schema 声明。
 *
 * 模块只声明自己的表结构；实际执行由 Core Migration 统一负责。
 */
return [
    'version' => '0.1.0',
    'sql' => [
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}media` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NULL,
    `disk` varchar(32) NOT NULL DEFAULT 'uploads',
    `path` varchar(500) NOT NULL,
    `mime` varchar(191) NOT NULL,
    `size` bigint unsigned NOT NULL DEFAULT 0,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_user_created` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
],
];
