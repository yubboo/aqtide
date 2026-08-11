<?php
declare(strict_types=1);

/**
 * AqTide 通知模块数据库 Schema 声明。
 *
 * 模块只声明自己的表结构；实际执行由 Core Migration 统一负责。
 */
return [
    'version' => '0.1.0',
    'sql' => [
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}notifications` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL,
    `type` varchar(100) NOT NULL,
    `payload` longtext NULL,
    `read_at` datetime NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_user_read` (`user_id`, `read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
],
];
