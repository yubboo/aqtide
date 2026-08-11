<?php
declare(strict_types=1);

namespace AqTide\Core\Database;

use PDO;
use RuntimeException;
use Throwable;

/**
 * AqTide 统一数据库迁移器。
 *
 * Core 与官方 Module 共用同一迁移执行引擎：
 * 1. Core Migration 以 source/core/database/migrations/<version>.php 递增；
 * 2. Module 继续通过自身 schema.php 声明版本；
 * 3. aq_migrations 记录已执行版本，避免每次升级重复执行；
 * 4. MySQL / MariaDB / PostgreSQL 均通过同一 Schema 编译链路；
 * 5. Installer 可选接收“真实单表创建成功”事件，只有数据库已经出现该表后才上报。
 */
final class Migration
{
    public function __construct(private readonly string $root)
    {
    }

    /**
     * 对指定 PDO 连接应用尚未执行的 Core 与 Module Schema。
     *
     * 第一个进度回调保持 Migration 级兼容格式；第二个表进度回调专供 Installer
     * 展示真实建表过程。普通运行时不传第二个回调，因此不会增加数据库元数据查询。
     *
     * @param null|callable(int,int,string,string,array<int,string>):void $progress
     * @param null|callable(string,int,int,int,int,string,string):void $tableProgress
     */
    public function migrate(
        PDO $pdo,
        string $prefix,
        string $driver = 'mysql',
        ?callable $progress = null,
        ?callable $tableProgress = null
    ): void {
        // ==================== 开始：Migration 上下文准备 ====================
        $adapter = new Adapter($driver);
        $migrationTable = $prefix . 'migrations';
        $coreFiles = glob($this->root . '/source/core/database/migrations/*.php') ?: [];
        usort(
            $coreFiles,
            static fn (string $left, string $right): int => version_compare(
                basename($left, '.php'),
                basename($right, '.php')
            )
        );

        if ($coreFiles === []) {
            throw new RuntimeException('没有找到 AqTide Core Migration。');
        }

        $moduleFiles = glob($this->root . '/modules/*/schema.php') ?: [];
        sort($moduleFiles);
        $progressTotal = max(1, count($coreFiles) + count($moduleFiles));
        $progressCurrent = 0;
        // ==================== 结束：Migration 上下文准备 ====================

        // ==================== 开始：Core Migration ====================
        foreach ($coreFiles as $file) {
            $version = basename($file, '.php');
            if (preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1) {
                throw new RuntimeException('Core Migration 文件名不是合法版本号：' . $file);
            }

            $migrationTableExists = in_array(
                $migrationTable,
                $adapter->tables($pdo, $prefix),
                true
            );
            if ($migrationTableExists && $this->applied($pdo, $adapter, $migrationTable, 'core', $version)) {
                $progressCurrent++;
                continue;
            }

            $sqlList = require $file;
            if (!is_array($sqlList)) {
                throw new RuntimeException('Core Migration 必须返回 SQL 数组：' . $file);
            }

            $createdTables = $this->executeSqlList(
                $pdo,
                $sqlList,
                $prefix,
                $driver,
                $tableProgress === null
                    ? null
                    : static function (string $table, int $tableCurrent, int $tableTotal) use (
                        $tableProgress,
                        &$progressCurrent,
                        $progressTotal,
                        $version
                    ): void {
                        $tableProgress(
                            $table,
                            $progressCurrent + 1,
                            $progressTotal,
                            $tableCurrent,
                            $tableTotal,
                            'core',
                            $version
                        );
                    }
            );

            // 0.1.0 本身会创建 migrations 表，因此执行后再次确认再记录。
            $migrationTableExists = in_array(
                $migrationTable,
                $adapter->tables($pdo, $prefix),
                true
            );
            if (!$migrationTableExists) {
                throw new RuntimeException('Core Migration 未能创建迁移记录表。');
            }

            if (!$this->applied($pdo, $adapter, $migrationTable, 'core', $version)) {
                $this->record($pdo, $adapter, $migrationTable, 'core', $version);
            }

            $progressCurrent++;
            if ($progress !== null) {
                $progress($progressCurrent, $progressTotal, 'core', $version, $createdTables);
            }
        }
        // ==================== 结束：Core Migration ====================

        // ==================== 开始：Module Schema Migration ====================
        foreach ($moduleFiles as $schemaFile) {
            $schema = require $schemaFile;
            if (!is_array($schema)) {
                throw new RuntimeException('模块 schema.php 必须返回数组：' . $schemaFile);
            }

            $module = basename(dirname($schemaFile));
            $version = trim((string) ($schema['version'] ?? ''));
            if (preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1) {
                throw new RuntimeException('模块 Schema 版本无效：' . $schemaFile);
            }

            $scope = 'module:' . $module;
            if ($this->applied($pdo, $adapter, $migrationTable, $scope, $version)) {
                $progressCurrent++;
                continue;
            }

            $sqlList = [];
            foreach (($schema['sql'] ?? []) as $sql) {
                if (is_string($sql) && trim($sql) !== '') {
                    $sqlList[] = $sql;
                }
            }

            $createdTables = $this->executeSqlList(
                $pdo,
                $sqlList,
                $prefix,
                $driver,
                $tableProgress === null
                    ? null
                    : static function (string $table, int $tableCurrent, int $tableTotal) use (
                        $tableProgress,
                        &$progressCurrent,
                        $progressTotal,
                        $scope,
                        $version
                    ): void {
                        $tableProgress(
                            $table,
                            $progressCurrent + 1,
                            $progressTotal,
                            $tableCurrent,
                            $tableTotal,
                            $scope,
                            $version
                        );
                    }
            );
            $this->record($pdo, $adapter, $migrationTable, $scope, $version);

            $progressCurrent++;
            if ($progress !== null) {
                $progress($progressCurrent, $progressTotal, $scope, $version, $createdTables);
            }
        }
        // ==================== 结束：Module Schema Migration ====================
    }

    /**
     * 执行一组 Schema SQL，并在每一张表被数据库真实创建后立即回调。
     *
     * @param list<string> $sqlList
     * @param null|callable(string,int,int):void $tableProgress
     * @return list<string> 本组 SQL 实际创建的数据表
     */
    private function executeSqlList(
        PDO $pdo,
        array $sqlList,
        string $prefix,
        string $driver,
        ?callable $tableProgress = null
    ): array {
        // ==================== 开始：Schema SQL 执行 ====================
        // MySQL/MariaDB 的部分 DDL 会隐式提交事务，因此不伪装成“全 DDL 原子事务”。
        $adapter = new Adapter($driver);
        $batchTablesBefore = $adapter->tables($pdo, $prefix);
        $reportedTables = [];
        $declaredTables = $this->declaredCreateTables($sqlList, $prefix);
        $declaredTotal = count($declaredTables);
        $tableCurrent = 0;

        try {
            foreach ($sqlList as $sql) {
                foreach (Schema::compile($sql, $prefix, $driver) as $statement) {
                    // 只有 Installer 要求单表进度时才做前后元数据快照；正常运行路径不承担额外查询成本。
                    $tablesBefore = $tableProgress !== null ? $adapter->tables($pdo, $prefix) : [];
                    $pdo->exec($statement);

                    if ($tableProgress === null) {
                        continue;
                    }

                    $tablesAfter = $adapter->tables($pdo, $prefix);
                    $newTables = array_values(array_diff($tablesAfter, $tablesBefore));
                    foreach ($newTables as $table) {
                        if (in_array($table, $reportedTables, true)) {
                            continue;
                        }
                        $reportedTables[] = $table;
                        $tableCurrent++;
                        $tableProgress(
                            $table,
                            $tableCurrent,
                            max($declaredTotal, $tableCurrent)
                        );
                    }
                }
            }
        } catch (Throwable $exception) {
            throw new RuntimeException('数据库初始化或迁移失败。', 0, $exception);
        }

        // Migration 级兼容回调继续使用“整组执行前后”的真实差异，不因 0.1.35 单表 UI 能力改变既有语义。
        $batchTablesAfter = $adapter->tables($pdo, $prefix);
        $createdTables = array_values(array_diff($batchTablesAfter, $batchTablesBefore));

        return $createdTables;
        // ==================== 结束：Schema SQL 执行 ====================
    }

    /**
     * 从 Schema 声明中提取 CREATE TABLE 目标，仅用于估算当前 Migration 的单表进度总数。
     * 真正的“成功”仍以 PDO 执行后数据库元数据中出现新表为准。
     *
     * @param list<string> $sqlList
     * @return list<string>
     */
    private function declaredCreateTables(array $sqlList, string $prefix): array
    {
        // ==================== 开始：声明表名提取 ====================
        $tables = [];
        foreach ($sqlList as $sql) {
            if (!is_string($sql) || $sql === '') {
                continue;
            }

            if (preg_match_all(
                '/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`"\[]?(\{\{prefix\}\})?([A-Za-z0-9_]+)[`"\]]?/i',
                $sql,
                $matches,
                PREG_SET_ORDER
            ) !== false) {
                foreach ($matches as $match) {
                    $hasPlaceholder = ($match[1] ?? '') === '{{prefix}}';
                    $name = (string) ($match[2] ?? '');
                    if ($name === '') {
                        continue;
                    }
                    $tables[] = $hasPlaceholder ? $prefix . $name : $name;
                }
            }
        }

        return array_values(array_unique($tables));
        // ==================== 结束：声明表名提取 ====================
    }

    private function applied(
        PDO $pdo,
        Adapter $adapter,
        string $table,
        string $scope,
        string $version
    ): bool {
        $sql = sprintf(
            'SELECT id FROM %s WHERE scope = :scope AND version = :version',
            $adapter->quote($table)
        );
        $statement = $pdo->prepare($sql);
        $statement->execute([
            ':scope' => $scope,
            ':version' => $version,
        ]);

        return $statement->fetchColumn() !== false;
    }

    private function record(
        PDO $pdo,
        Adapter $adapter,
        string $table,
        string $scope,
        string $version
    ): void {
        $sql = sprintf(
            'INSERT INTO %s (scope, version, applied_at) VALUES (:scope, :version, :applied_at)',
            $adapter->quote($table)
        );
        $statement = $pdo->prepare($sql);
        $statement->execute([
            ':scope' => $scope,
            ':version' => $version,
            ':applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
