<?php
declare(strict_types=1);

/**
 * AqTide 0.1.12 数据平台基础表。
 *
 * 这一版只建立平台级能力：统一身份应用、外部身份映射、数据订阅、
 * 事件 Outbox 与数据库迁移历史。Discuz / WordPress 等具体连接器不进入 Core。
 */
return [
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}identity_apps` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `app_key` varchar(64) NOT NULL,
    `name` varchar(128) NOT NULL,
    `secret_hash` varchar(255) NOT NULL,
    `callback_url` varchar(500) NULL,
    `status` varchar(32) NOT NULL DEFAULT 'active',
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_app_key` (`app_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}identity_links` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL,
    `provider` varchar(64) NOT NULL,
    `external_id` varchar(191) NOT NULL,
    `external_username` varchar(191) NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_provider_external` (`provider`, `external_id`),
    KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}data_subscriptions` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(128) NOT NULL,
    `topic` varchar(191) NOT NULL,
    `target` varchar(191) NOT NULL,
    `status` varchar(32) NOT NULL DEFAULT 'active',
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_topic_status` (`topic`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}data_outbox` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `event_id` varchar(64) NOT NULL,
    `subscription_id` bigint unsigned NOT NULL,
    `topic` varchar(191) NOT NULL,
    `target` varchar(191) NOT NULL,
    `payload` longtext NOT NULL,
    `status` varchar(32) NOT NULL DEFAULT 'pending',
    `attempts` int unsigned NOT NULL DEFAULT 0,
    `available_at` datetime NOT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_event_id` (`event_id`),
    KEY `idx_outbox_status` (`status`, `available_at`),
    KEY `idx_subscription_id` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}data_transfer_jobs` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `job_id` varchar(64) NOT NULL,
    `source_driver` varchar(32) NOT NULL,
    `target_driver` varchar(32) NOT NULL,
    `status` varchar(32) NOT NULL,
    `report` longtext NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_job_id` (`job_id`),
    KEY `idx_transfer_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];
