<?php
declare(strict_types=1);

/**
 * AqTide 论坛模块数据库 Schema 声明。
 *
 * 模块只声明自己的表结构；实际执行由 Core Migration 统一负责。
 */
return [
    'version' => '0.1.0',
    'sql' => [
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}forums` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(120) NOT NULL,
    `description` text NULL,
    `display_order` int NOT NULL DEFAULT 0,
    `status` varchar(32) NOT NULL DEFAULT 'open',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}threads` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `forum_id` bigint unsigned NOT NULL,
    `user_id` bigint unsigned NOT NULL,
    `title` varchar(255) NOT NULL,
    `status` varchar(32) NOT NULL DEFAULT 'open',
    `reply_count` int unsigned NOT NULL DEFAULT 0,
    `view_count` bigint unsigned NOT NULL DEFAULT 0,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_forum_updated` (`forum_id`, `updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}forum_posts` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `thread_id` bigint unsigned NOT NULL,
    `user_id` bigint unsigned NOT NULL,
    `content` longtext NOT NULL,
    `floor` int unsigned NOT NULL DEFAULT 1,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_thread_floor` (`thread_id`, `floor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
],
];
