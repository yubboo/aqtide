<?php
declare(strict_types=1);

/**
 * AqTide 0.1.12 多数据库 Schema / Adapter 静态兼容测试。
 *
 * 当前 CI 环境未必安装 MySQL / PostgreSQL 服务，因此本测试重点验证：
 * 1. 三种主数据库驱动均被 Adapter 接受；
 * 2. 所有 Core / Module Schema 均能编译成 PostgreSQL DDL；
 * 3. PostgreSQL DDL 不残留 MySQL 专属 AUTO_INCREMENT / ENGINE / 反引号；
 * 4. 跨数据库 Transfer 核心类可被自动加载。
 */

$root = dirname(__DIR__);
require $root . '/autoload.php';

use AqTide\Core\Database\Adapter;
use AqTide\Core\Database\Schema;
use AqTide\Core\Database\Transfer;

$errors = [];

// ==================== 开始：Adapter 基础能力测试 ====================
$expectations = [
    'mysql' => [3306, 'pdo_mysql'],
    'mariadb' => [3306, 'pdo_mysql'],
    'pgsql' => [5432, 'pdo_pgsql'],
];

foreach ($expectations as $driver => [$port, $extension]) {
    $adapter = new Adapter($driver);
    if ($adapter->driver() !== $driver) {
        $errors[] = 'Adapter driver 不一致：' . $driver;
    }
    if ($adapter->defaultPort() !== $port) {
        $errors[] = 'Adapter 默认端口错误：' . $driver;
    }
    if ($adapter->requiredExtension() !== $extension) {
        $errors[] = 'Adapter 扩展映射错误：' . $driver;
    }
}
// ==================== 结束：Adapter 基础能力测试 ====================

// ==================== 开始：Schema 跨驱动编译测试 ====================
$sqlList = [];
foreach (glob($root . '/source/core/database/migrations/*.php') ?: [] as $migrationFile) {
    $core = require $migrationFile;
    if (!is_array($core)) {
        $errors[] = 'Core Migration 返回值无效：' . $migrationFile;
        continue;
    }
    foreach ($core as $sql) {
        if (is_string($sql)) {
            $sqlList[] = $sql;
        }
    }
}
foreach (glob($root . '/modules/*/schema.php') ?: [] as $schemaFile) {
    $schema = require $schemaFile;
    if (!is_array($schema)) {
        $errors[] = '模块 Schema 返回值无效：' . $schemaFile;
        continue;
    }
    foreach (($schema['sql'] ?? []) as $sql) {
        if (is_string($sql)) {
            $sqlList[] = $sql;
        }
    }
}

if ($sqlList === []) {
    $errors[] = '没有找到可测试的数据库 Schema。';
}

foreach ($sqlList as $index => $sql) {
    $mysql = Schema::compile($sql, 'aq_', 'mysql');
    $maria = Schema::compile($sql, 'aq_', 'mariadb');
    $pgsql = Schema::compile($sql, 'aq_', 'pgsql');

    if ($mysql === [] || $maria === [] || $pgsql === []) {
        $errors[] = 'Schema 编译结果为空：#' . $index;
        continue;
    }

    $pgsqlSql = implode("\n", $pgsql);
    foreach (['AUTO_INCREMENT', 'ENGINE=InnoDB', '`'] as $mysqlOnly) {
        if (str_contains($pgsqlSql, $mysqlOnly)) {
            $errors[] = 'PostgreSQL DDL 残留 MySQL 语法 ' . $mysqlOnly . '：#' . $index;
        }
    }
}
// ==================== 结束：Schema 跨驱动编译测试 ====================

if (!class_exists(Transfer::class)) {
    $errors[] = '跨数据库 Transfer 无法自动加载。';
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, '多数据库 Adapter / Schema / Transfer 静态兼容测试通过。' . PHP_EOL);
