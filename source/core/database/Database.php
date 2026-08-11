<?php
declare(strict_types=1);

namespace AqTide\Core\Database;

use AqTide\Core\Config;
use RuntimeException;

/**
 * AqTide 数据库统一入口。
 *
 * 0.1.11 起真正通过 Adapter 统一 MySQL、MariaDB 与 PostgreSQL 连接能力；
 * 业务层不应自行判断驱动，也不应在 Controller 中散落 PDO 连接代码。
 */
final class Database
{
    private ?Connection $connection = null;
    private ?Adapter $adapter = null;

    public function __construct(private readonly Config $config)
    {
    }

    public function connection(): Connection
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        // ==================== 开始：数据库连接建立 ====================
        $databaseConfig = $this->config->get('database', []);
        if (!is_array($databaseConfig)) {
            throw new RuntimeException('数据库配置格式无效。');
        }

        if (trim((string) ($databaseConfig['database'] ?? '')) === '') {
            throw new RuntimeException('尚未配置站点数据库。');
        }

        $pdo = $this->adapter()->connect($databaseConfig);
        $this->connection = new Connection($pdo);

        return $this->connection;
        // ==================== 结束：数据库连接建立 ====================
    }

    public function adapter(): Adapter
    {
        if ($this->adapter !== null) {
            return $this->adapter;
        }

        $databaseConfig = $this->config->get('database', []);
        if (!is_array($databaseConfig)) {
            throw new RuntimeException('数据库配置格式无效。');
        }

        $this->adapter = Adapter::fromConfig($databaseConfig);

        return $this->adapter;
    }

    public function query(): Query
    {
        return new Query($this->connection()->pdo());
    }

    public function prefix(): string
    {
        return (string) $this->config->get('database.prefix', 'aq_');
    }

    public function driver(): string
    {
        return $this->adapter()->driver();
    }
}
