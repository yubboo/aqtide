<?php
declare(strict_types=1);

namespace AqTide\Core\Database;

use InvalidArgumentException;

/**
 * AqTide 数据库 Schema 辅助工具。
 *
 * 业务模块仍只维护一份简洁 Schema SQL；Core 在迁移阶段根据数据库驱动
 * 将当前 0.1.x 使用的通用建表语法转换为 MySQL/MariaDB 或 PostgreSQL。
 */
final class Schema
{
    public static function applyPrefix(string $sql, string $prefix): string
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,31}$/', $prefix) !== 1) {
            throw new InvalidArgumentException('数据库表前缀格式非法。');
        }

        return str_replace('{{prefix}}', $prefix, $sql);
    }

    /**
     * 按数据库驱动生成可执行 SQL。
     *
     * @return list<string>
     */
    public static function compile(string $sql, string $prefix, string $driver): array
    {
        $sql = self::applyPrefix($sql, $prefix);
        if ($driver !== 'pgsql') {
            return [$sql];
        }

        return self::compilePostgreSql($sql);
    }

    /**
     * 安全引用表名 / 标识符。
     */
    public static function quoteIdentifier(string $identifier, string $driver): string
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/', $identifier) !== 1) {
            throw new InvalidArgumentException('数据库标识符格式非法。');
        }

        return $driver === 'pgsql'
            ? '"' . $identifier . '"'
            : '`' . $identifier . '`';
    }

    /**
     * 将 AqTide 0.1.x 当前建表子集转换为 PostgreSQL。
     *
     * @return list<string>
     */
    private static function compilePostgreSql(string $sql): array
    {
        // ==================== 开始：PostgreSQL Schema 转换 ====================
        if (preg_match('/CREATE TABLE IF NOT EXISTS `([^`]+)`/i', $sql, $tableMatch) !== 1) {
            return [str_replace('`', '"', $sql)];
        }

        $table = $tableMatch[1];
        $indexes = [];

        $sql = preg_replace_callback(
            '/,\s*KEY `([^`]+)` \(([^\)]+)\)/i',
            static function (array $match) use (&$indexes): string {
                $indexes[] = [
                    'name' => $match[1],
                    'columns' => str_replace('`', '"', $match[2]),
                ];
                return '';
            },
            $sql
        ) ?? $sql;

        $sql = preg_replace_callback(
            '/UNIQUE KEY `([^`]+)` \(([^\)]+)\)/i',
            static fn (array $match): string => 'CONSTRAINT "' . $match[1] . '" UNIQUE ('
                . str_replace('`', '"', $match[2]) . ')',
            $sql
        ) ?? $sql;

        $replacements = [
            '/bigint unsigned NOT NULL AUTO_INCREMENT/i' => 'BIGSERIAL NOT NULL',
            '/bigint unsigned/i' => 'BIGINT',
            '/int unsigned/i' => 'INTEGER',
            '/tinyint\(1\)/i' => 'SMALLINT',
            '/longtext/i' => 'TEXT',
            '/datetime/i' => 'TIMESTAMP',
            '/\)\s*ENGINE=InnoDB\s+DEFAULT CHARSET=utf8mb4\s+COLLATE=utf8mb4_unicode_ci\s*$/is' => ')',
        ];

        foreach ($replacements as $pattern => $replacement) {
            $sql = preg_replace($pattern, $replacement, $sql) ?? $sql;
        }

        $sql = str_replace('`', '"', $sql);
        $statements = [trim($sql)];

        foreach ($indexes as $index) {
            $indexName = substr($table . '_' . $index['name'], 0, 63);
            $statements[] = sprintf(
                'CREATE INDEX IF NOT EXISTS "%s" ON "%s" (%s)',
                $indexName,
                $table,
                $index['columns']
            );
        }

        return $statements;
        // ==================== 结束：PostgreSQL Schema 转换 ====================
    }
}
