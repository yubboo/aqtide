<?php
declare(strict_types=1);

/**
 * AqTide AI模块数据库 Schema 声明。
 *
 * 模块只声明自己的表结构；实际执行由 Core Migration 统一负责。
 */
return [
    'version' => '0.1.0',
    'sql' => [
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}ai_conversations` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NULL,
    `title` varchar(255) NOT NULL,
    `provider` varchar(64) NULL,
    `model` varchar(128) NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_user_updated` (`user_id`, `updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
],
];
