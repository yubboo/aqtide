<?php
declare(strict_types=1);

/**
 * AqTide 博客模块数据库 Schema 声明。
 *
 * 模块只声明自己的表结构；实际执行由 Core Migration 统一负责。
 */
return [
    'version' => '0.1.0',
    'sql' => [
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}blog_posts` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL,
    `title` varchar(255) NOT NULL,
    `slug` varchar(191) NOT NULL,
    `content` longtext NOT NULL,
    `status` varchar(32) NOT NULL DEFAULT 'draft',
    `published_at` datetime NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_slug` (`slug`),
    KEY `idx_user_status` (`user_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
],
];
