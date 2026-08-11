<?php
declare(strict_types=1);

/**
 * AqTide 0.1.12 数据平台基础能力静态测试。
 *
 * 当前测试环境不要求真实数据库服务，重点检查：
 * 1. Identity / Subscription / ConnectorRegistry 能通过 Application 注册；
 * 2. Connector 契约可注册、查询并阻止重复 ID；
 * 3. 0.1.12 Core Migration 同时可编译为 MySQL 与 PostgreSQL Schema；
 * 4. 数据平台表不会残留 PostgreSQL 不支持的 MySQL 专属建表语法。
 */

$root = dirname(__DIR__);
require $root . '/autoload.php';

use AqTide\Core\Application;
use AqTide\Core\Data\Connector;
use AqTide\Core\Data\ConnectorRegistry;
use AqTide\Core\Data\Subscription;
use AqTide\Core\Database\Schema;
use AqTide\Core\Identity\Identity;

$errors = [];

// ==================== 开始：Application 服务注册测试 ====================
$app = Application::create($root);
if (!$app->identity() instanceof Identity) {
    $errors[] = 'Identity 服务没有正确注册。';
}
if (!$app->dataSubscriptions() instanceof Subscription) {
    $errors[] = 'Subscription 服务没有正确注册。';
}
if (!$app->dataConnectors() instanceof ConnectorRegistry) {
    $errors[] = 'ConnectorRegistry 没有正确注册。';
}
// ==================== 结束：Application 服务注册测试 ====================

// ==================== 开始：ConnectorRegistry 行为测试 ====================
$connector = new class implements Connector {
    public function id(): string
    {
        return 'test-source';
    }

    public function label(): string
    {
        return '测试数据源';
    }

    public function capabilities(): array
    {
        return [
            'import' => true,
            'export' => false,
            'identity' => true,
        ];
    }

    public function probe(array $config): array
    {
        return ['ok' => true, 'config_keys' => array_keys($config)];
    }
};

$registry = $app->dataConnectors();
$registry->register($connector);
if (!$registry->has('test-source')) {
    $errors[] = 'ConnectorRegistry 注册后无法查询连接器。';
}
if ($registry->get('test-source')->label() !== '测试数据源') {
    $errors[] = 'ConnectorRegistry 返回了错误连接器。';
}

try {
    $registry->register($connector);
    $errors[] = 'ConnectorRegistry 没有阻止重复连接器 ID。';
} catch (RuntimeException) {
    // 预期行为。
}
// ==================== 结束：ConnectorRegistry 行为测试 ====================

// ==================== 开始：数据平台 Schema 编译测试 ====================
$migration = require $root . '/source/core/database/migrations/0.1.12.php';
if (!is_array($migration) || count($migration) < 5) {
    $errors[] = '0.1.12 数据平台 Migration 不完整。';
} else {
    $mysqlSql = '';
    $pgsqlSql = '';

    foreach ($migration as $sql) {
        if (!is_string($sql)) {
            $errors[] = '0.1.12 Migration 包含非字符串 SQL。';
            continue;
        }
        $mysqlSql .= implode("\n", Schema::compile($sql, 'aq_', 'mysql')) . "\n";
        $pgsqlSql .= implode("\n", Schema::compile($sql, 'aq_', 'pgsql')) . "\n";
    }

    foreach ([
        'aq_identity_apps',
        'aq_identity_links',
        'aq_data_subscriptions',
        'aq_data_outbox',
        'aq_data_transfer_jobs',
    ] as $table) {
        if (!str_contains($mysqlSql, $table) || !str_contains($pgsqlSql, $table)) {
            $errors[] = '数据平台表未同时进入 MySQL/PostgreSQL Schema：' . $table;
        }
    }

    foreach (['AUTO_INCREMENT', 'ENGINE=InnoDB', '`'] as $mysqlOnly) {
        if (str_contains($pgsqlSql, $mysqlOnly)) {
            $errors[] = 'PostgreSQL 数据平台 DDL 残留 MySQL 语法：' . $mysqlOnly;
        }
    }
}
// ==================== 结束：数据平台 Schema 编译测试 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "AqTide 统一身份 / 数据订阅 / Connector 基础测试通过。\n");
