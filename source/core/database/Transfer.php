<?php
declare(strict_types=1);

namespace AqTide\Core\Database;

use PDO;
use RuntimeException;
use Throwable;

/**
 * AqTide 跨数据库数据迁移器。
 *
 * 用途：在保持 AqTide 逻辑 Schema 不变的前提下，将已安装站点从
 * MySQL / MariaDB / PostgreSQL 迁移到另一种受支持数据库。
 *
 * 安全规则：
 * 1. 源端与目标端先升级到当前 Schema，再开始复制；
 * 2. 目标数据库已有数据时，只接受与源端行数和内容摘要完全一致的结果；
 * 3. 逐表保留主键复制并校验内容，全部通过后调用方才可以切换 aq-config.php；
 * 4. 数据库迁移过程记录到 data_transfer_jobs，供后续后台迁移中心复用。
 */
final class Transfer
{
    public function __construct(private readonly string $root)
    {
    }

    /**
     * 执行跨数据库迁移。
     *
     * @param array<string, mixed> $sourceConfig
     * @param array<string, mixed> $targetConfig
     * @return array{job_id:string,source_driver:string,target_driver:string,tables:int,rows:int,details:array<string,int>}
     */
    public function migrate(array $sourceConfig, array $targetConfig): array
    {
        // ==================== 开始：跨数据库迁移准备 ====================
        $sourceAdapter = Adapter::fromConfig($sourceConfig);
        $targetAdapter = Adapter::fromConfig($targetConfig);
        $sourcePrefix = $this->prefix($sourceConfig);
        $targetPrefix = $this->prefix($targetConfig);

        if ($this->sameEndpoint($sourceConfig, $targetConfig)) {
            throw new RuntimeException('源数据库与目标数据库相同，拒绝执行无意义迁移。');
        }

        $sourcePdo = $sourceAdapter->connect($sourceConfig);
        $targetPdo = $targetAdapter->connect($targetConfig);
        $migration = new Migration($this->root);

        // 跨库迁移必须以当前 AqTide Schema 为基准，避免旧站点缺少新表时静默丢数据。
        $migration->migrate($sourcePdo, $sourcePrefix, $sourceAdapter->driver());
        $migration->migrate($targetPdo, $targetPrefix, $targetAdapter->driver());

        $sourceTables = $sourceAdapter->tables($sourcePdo, $sourcePrefix);
        if ($sourceTables === []) {
            throw new RuntimeException('源数据库没有找到 AqTide 数据表。');
        }
        $targetTables = $targetAdapter->tables($targetPdo, $targetPrefix);

        $jobId = 'dbx_' . bin2hex(random_bytes(12));
        $this->writeHistory(
            $sourcePdo,
            $sourceAdapter,
            $sourcePrefix,
            $jobId,
            $sourceAdapter->driver(),
            $targetAdapter->driver(),
            'running',
            null
        );
        // ==================== 结束：跨数据库迁移准备 ====================

        try {
            // ==================== 开始：逐表数据复制 ====================
            $details = [];
            $rows = 0;

            foreach ($sourceTables as $sourceTable) {
                $suffix = substr($sourceTable, strlen($sourcePrefix));
                if ($suffix === '') {
                    continue;
                }

                // migrations 属于目标数据库自己的升级状态，不能把源端 applied_at 原样覆盖过去。
                if ($suffix === 'migrations') {
                    continue;
                }

                $targetTable = $targetPrefix . $suffix;
                if (!in_array($targetTable, $targetTables, true)) {
                    // 当前 Core/Module 尚未声明的扩展表不能静默丢失。
                    throw new RuntimeException('目标 Schema 缺少数据表：' . $targetTable);
                }

                $sourceCount = $sourceAdapter->rowCount($sourcePdo, $sourceTable);
                $targetCount = $targetAdapter->rowCount($targetPdo, $targetTable);

                $sourceColumns = $sourceAdapter->columns($sourcePdo, $sourceTable);
                $targetColumns = $targetAdapter->columns($targetPdo, $targetTable);
                $columns = array_values(array_intersect($sourceColumns, $targetColumns));
                if ($columns === []) {
                    throw new RuntimeException('源表与目标表没有可迁移的公共字段：' . $sourceTable);
                }

                if ($targetCount === 0) {
                    $this->copyTable(
                        $sourcePdo,
                        $targetPdo,
                        $sourceAdapter,
                        $targetAdapter,
                        $sourceTable,
                        $targetTable,
                        $columns
                    );
                } elseif ($targetCount !== $sourceCount) {
                    throw new RuntimeException('目标数据表已有不同数量的数据，拒绝覆盖：' . $targetTable);
                }

                $copied = $targetAdapter->rowCount($targetPdo, $targetTable);
                if ($copied !== $sourceCount) {
                    throw new RuntimeException(sprintf(
                        '数据迁移校验失败：%s 源端 %d 行，目标端 %d 行。',
                        $sourceTable,
                        $sourceCount,
                        $copied
                    ));
                }

                $sourceDigest = $this->tableDigest($sourcePdo, $sourceAdapter, $sourceTable, $columns);
                $targetDigest = $this->tableDigest($targetPdo, $targetAdapter, $targetTable, $columns);
                if (!hash_equals($sourceDigest, $targetDigest)) {
                    throw new RuntimeException('数据迁移内容校验失败：' . $sourceTable);
                }

                $targetAdapter->resetIdentity($targetPdo, $targetTable);
                $details[$suffix] = $copied;
                $rows += $copied;
            }
            // ==================== 结束：逐表数据复制 ====================

            $report = [
                'job_id' => $jobId,
                'source_driver' => $sourceAdapter->driver(),
                'target_driver' => $targetAdapter->driver(),
                'tables' => count($details),
                'rows' => $rows,
                'details' => $details,
            ];
            $reportJson = json_encode(
                $report,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

            $completedAt = date('Y-m-d H:i:s');
            $this->writeHistory(
                $sourcePdo,
                $sourceAdapter,
                $sourcePrefix,
                $jobId,
                $sourceAdapter->driver(),
                $targetAdapter->driver(),
                'completed',
                $reportJson,
                $completedAt
            );
            $this->writeHistory(
                $targetPdo,
                $targetAdapter,
                $targetPrefix,
                $jobId,
                $sourceAdapter->driver(),
                $targetAdapter->driver(),
                'completed',
                $reportJson,
                $completedAt
            );

            return $report;
        } catch (Throwable $exception) {
            $failure = json_encode(
                ['message' => $exception->getMessage()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            $failedAt = date('Y-m-d H:i:s');
            $this->writeHistory(
                $sourcePdo,
                $sourceAdapter,
                $sourcePrefix,
                $jobId,
                $sourceAdapter->driver(),
                $targetAdapter->driver(),
                'failed',
                is_string($failure) ? $failure : null,
                $failedAt
            );
            $this->writeHistory(
                $targetPdo,
                $targetAdapter,
                $targetPrefix,
                $jobId,
                $sourceAdapter->driver(),
                $targetAdapter->driver(),
                'failed',
                is_string($failure) ? $failure : null,
                $failedAt
            );

            throw $exception;
        }
    }

    /**
     * 计算跨数据库稳定内容摘要，用于复制后核对以及二次执行时安全确认。
     *
     * @param list<string> $columns
     */
    private function tableDigest(PDO $pdo, Adapter $adapter, string $table, array $columns): string
    {
        // ==================== 开始：数据内容摘要 ====================
        $quoted = implode(', ', array_map(
            static fn (string $column): string => $adapter->quote($column),
            $columns
        ));
        $orderColumn = $adapter->quote($columns[0]);
        $statement = $pdo->query(sprintf(
            'SELECT %s FROM %s ORDER BY %s ASC',
            $quoted,
            $adapter->quote($table),
            $orderColumn
        ));

        $context = hash_init('sha256');
        while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
            $normalized = [];
            foreach ($columns as $column) {
                $value = $row[$column] ?? null;
                $normalized[] = $value === null ? null : (string) $value;
            }
            hash_update(
                $context,
                json_encode(
                    $normalized,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ) . "\n"
            );
        }

        return hash_final($context);
        // ==================== 结束：数据内容摘要 ====================
    }

    /**
     * @param list<string> $columns
     */
    private function copyTable(
        PDO $sourcePdo,
        PDO $targetPdo,
        Adapter $sourceAdapter,
        Adapter $targetAdapter,
        string $sourceTable,
        string $targetTable,
        array $columns
    ): void {
        // ==================== 开始：单表流式复制 ====================
        $sourceColumns = implode(', ', array_map(
            static fn (string $column): string => $sourceAdapter->quote($column),
            $columns
        ));
        $targetColumns = implode(', ', array_map(
            static fn (string $column): string => $targetAdapter->quote($column),
            $columns
        ));
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $select = $sourcePdo->query(sprintf(
            'SELECT %s FROM %s',
            $sourceColumns,
            $sourceAdapter->quote($sourceTable)
        ));
        $insert = $targetPdo->prepare(sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $targetAdapter->quote($targetTable),
            $targetColumns,
            $placeholders
        ));

        $targetPdo->beginTransaction();
        try {
            while (($row = $select->fetch(PDO::FETCH_ASSOC)) !== false) {
                $values = [];
                foreach ($columns as $column) {
                    $values[] = $row[$column] ?? null;
                }
                $insert->execute($values);
            }
            $targetPdo->commit();
        } catch (Throwable $exception) {
            if ($targetPdo->inTransaction()) {
                $targetPdo->rollBack();
            }
            throw new RuntimeException('复制数据表失败：' . $sourceTable, 0, $exception);
        }
        // ==================== 结束：单表流式复制 ====================
    }

    /**
     * 新建或更新数据库迁移历史。
     */
    private function writeHistory(
        PDO $pdo,
        Adapter $adapter,
        string $prefix,
        string $jobId,
        string $sourceDriver,
        string $targetDriver,
        string $status,
        ?string $report,
        ?string $timestamp = null
    ): void {
        // ==================== 开始：数据库迁移历史 ====================
        $table = $prefix . 'data_transfer_jobs';
        if (!in_array($table, $adapter->tables($pdo, $prefix), true)) {
            return;
        }

        $quoted = $adapter->quote($table);
        $find = $pdo->prepare('SELECT id FROM ' . $quoted . ' WHERE job_id = :job_id');
        $find->execute([':job_id' => $jobId]);
        $id = $find->fetchColumn();
        $now = $timestamp ?? date('Y-m-d H:i:s');

        if ($id !== false) {
            $update = $pdo->prepare(
                'UPDATE ' . $quoted
                . ' SET status = :status, report = :report, updated_at = :updated_at WHERE id = :id'
            );
            $update->execute([
                ':status' => $status,
                ':report' => $report,
                ':updated_at' => $now,
                ':id' => (int) $id,
            ]);
            return;
        }

        $insert = $pdo->prepare(
            'INSERT INTO ' . $quoted
            . ' (job_id, source_driver, target_driver, status, report, created_at, updated_at) '
            . 'VALUES (:job_id, :source_driver, :target_driver, :status, :report, :created_at, :updated_at)'
        );
        $insert->execute([
            ':job_id' => $jobId,
            ':source_driver' => $sourceDriver,
            ':target_driver' => $targetDriver,
            ':status' => $status,
            ':report' => $report,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        // ==================== 结束：数据库迁移历史 ====================
    }

    /**
     * @param array<string, mixed> $config
     */
    private function prefix(array $config): string
    {
        $prefix = trim((string) ($config['prefix'] ?? 'aq_'));
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,31}$/', $prefix) !== 1) {
            throw new RuntimeException('数据库表前缀格式非法。');
        }

        return $prefix;
    }

    /**
     * @param array<string, mixed> $source
     * @param array<string, mixed> $target
     */
    private function sameEndpoint(array $source, array $target): bool
    {
        foreach (['driver', 'host', 'port', 'database', 'prefix'] as $key) {
            if ((string) ($source[$key] ?? '') !== (string) ($target[$key] ?? '')) {
                return false;
            }
        }

        return true;
    }
}
