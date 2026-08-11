<?php
declare(strict_types=1);

namespace AqTide\Core\Database;

use PDO;
use PDOException;
use RuntimeException;

/**
 * AqTide 数据库驱动适配器。
 *
 * 设计目标：
 * 1. Core 与业务层只面对统一数据库能力，不在各处判断 MySQL / PostgreSQL；
 * 2. MySQL 与 MariaDB 共享 PDO MySQL 协议，但保留独立 driver 标识；
 * 3. 数据库迁移、跨库搬迁、表结构探测统一复用本适配器。
 */
final class Adapter
{
    /** @var list<string> */
    private const SUPPORTED_DRIVERS = ['mysql', 'mariadb', 'pgsql'];

    public function __construct(private readonly string $driver)
    {
        if (!in_array($driver, self::SUPPORTED_DRIVERS, true)) {
            throw new RuntimeException('不支持的数据库驱动：' . $driver);
        }
    }

    /**
     * 根据配置创建适配器。
     *
     * @param array<string, mixed> $config
     */
    public static function fromConfig(array $config): self
    {
        $driver = strtolower(trim((string) ($config['driver'] ?? 'mysql')));

        return new self($driver);
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function defaultPort(): int
    {
        return $this->driver === 'pgsql' ? 5432 : 3306;
    }

    public function requiredExtension(): string
    {
        return $this->driver === 'pgsql' ? 'pdo_pgsql' : 'pdo_mysql';
    }

    /**
     * 创建真实 PDO 连接。
     *
     * @param array<string, mixed> $config
     */
    public function connect(array $config): PDO
    {
        // ==================== 开始：统一 PDO 连接 ====================
        $extension = $this->requiredExtension();
        if (!extension_loaded($extension)) {
            throw new RuntimeException('当前 PHP 未安装数据库扩展：' . $extension);
        }

        $host = trim((string) ($config['host'] ?? '127.0.0.1'));
        $port = (int) ($config['port'] ?? $this->defaultPort());
        $database = trim((string) ($config['database'] ?? ''));
        $username = trim((string) ($config['username'] ?? ''));
        $password = (string) ($config['password'] ?? '');
        $charset = trim((string) ($config['charset'] ?? 'utf8mb4'));

        if ($host === '' || $database === '' || $username === '') {
            throw new RuntimeException('数据库连接参数不完整。');
        }
        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('数据库端口必须位于 1-65535 范围内。');
        }

        if ($this->driver === 'pgsql') {
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s;connect_timeout=5',
                $host,
                $port,
                $database
            );
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $host,
                $port,
                $database,
                $charset !== '' ? $charset : 'utf8mb4'
            );
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if ($this->driver !== 'pgsql') {
            $options[PDO::ATTR_EMULATE_PREPARES] = false;
            $options[PDO::ATTR_TIMEOUT] = 5;
        }

        try {
            $pdo = new PDO($dsn, $username, $password, $options);
            $pdo->query('SELECT 1')->fetchColumn();
        } catch (PDOException $exception) {
            throw new RuntimeException('数据库连接失败。', 0, $exception);
        }

        return $pdo;
        // ==================== 结束：统一 PDO 连接 ====================
    }

    /**
     * 安全引用数据库标识符。
     */
    public function quote(string $identifier): string
    {
        return Schema::quoteIdentifier($identifier, $this->driver);
    }

    /**
     * 返回指定前缀下的表名。
     *
     * @return list<string>
     */
    public function tables(PDO $pdo, string $prefix): array
    {
        // ==================== 开始：数据库表探测 ====================
        if ($this->driver === 'pgsql') {
            $statement = $pdo->prepare(
                'SELECT table_name FROM information_schema.tables '
                . 'WHERE table_schema = current_schema() AND table_name LIKE :prefix '
                . 'ORDER BY table_name ASC'
            );
        } else {
            $statement = $pdo->prepare(
                'SELECT TABLE_NAME FROM information_schema.TABLES '
                . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE :prefix '
                . 'ORDER BY TABLE_NAME ASC'
            );
        }

        $statement->execute([':prefix' => addcslashes($prefix, '_%') . '%']);
        $tables = [];
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $table) {
            if (is_string($table) && $table !== '') {
                $tables[] = $table;
            }
        }

        return $tables;
        // ==================== 结束：数据库表探测 ====================
    }

    /**
     * 返回表字段名称，保持数据库中的物理顺序。
     *
     * @return list<string>
     */
    public function columns(PDO $pdo, string $table): array
    {
        // ==================== 开始：字段结构探测 ====================
        if ($this->driver === 'pgsql') {
            $statement = $pdo->prepare(
                'SELECT column_name FROM information_schema.columns '
                . 'WHERE table_schema = current_schema() AND table_name = :table '
                . 'ORDER BY ordinal_position ASC'
            );
            $statement->execute([':table' => $table]);
        } else {
            $statement = $pdo->prepare(
                'SELECT COLUMN_NAME FROM information_schema.COLUMNS '
                . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table '
                . 'ORDER BY ORDINAL_POSITION ASC'
            );
            $statement->execute([':table' => $table]);
        }

        $columns = [];
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $column) {
            if (is_string($column) && $column !== '') {
                $columns[] = $column;
            }
        }

        return $columns;
        // ==================== 结束：字段结构探测 ====================
    }

    public function rowCount(PDO $pdo, string $table): int
    {
        $sql = 'SELECT COUNT(*) FROM ' . $this->quote($table);

        return (int) $pdo->query($sql)->fetchColumn();
    }

    /**
     * 跨库迁移显式写入主键后，修正 PostgreSQL sequence。
     * MySQL / MariaDB 会在写入更大 AUTO_INCREMENT 值后自行推进。
     */
    public function resetIdentity(PDO $pdo, string $table, string $column = 'id'): void
    {
        if ($this->driver !== 'pgsql') {
            return;
        }

        // ==================== 开始：PostgreSQL Sequence 修正 ====================
        if (!in_array($column, $this->columns($pdo, $table), true)) {
            return;
        }

        $sequenceStatement = $pdo->prepare('SELECT pg_get_serial_sequence(:table, :column)');
        $sequenceStatement->execute([
            ':table' => $table,
            ':column' => $column,
        ]);
        $sequence = $sequenceStatement->fetchColumn();
        if (!is_string($sequence) || $sequence === '') {
            return;
        }

        $maxSql = sprintf(
            'SELECT COALESCE(MAX(%s), 0) FROM %s',
            $this->quote($column),
            $this->quote($table)
        );
        $max = (int) $pdo->query($maxSql)->fetchColumn();

        $statement = $pdo->prepare('SELECT setval(CAST(:sequence AS regclass), :value, :called)');
        $statement->execute([
            ':sequence' => $sequence,
            ':value' => max(1, $max),
            ':called' => $max > 0,
        ]);
        // ==================== 结束：PostgreSQL Sequence 修正 ====================
    }
}
