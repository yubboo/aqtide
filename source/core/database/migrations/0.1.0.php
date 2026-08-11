<?php
declare(strict_types=1);

/**
 * AqTide 0.1.0 Core 数据库结构。
 *
 * 这里只允许系统级表，Blog、Forum、AI 等业务表归各自模块 schema.php 声明。
 */
return [
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}settings` (
    `setting_key` varchar(191) NOT NULL,
    `setting_value` longtext NULL,
    `autoload` tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    <<<'SQL'
CREATE TABLE IF NOT EXISTS `{{prefix}}migrations` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `scope` varchar(100) NOT NULL,
    `version` varchar(32) NOT NULL,
    `applied_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_scope_version` (`scope`, `version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];
