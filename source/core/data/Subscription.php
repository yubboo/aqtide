<?php
declare(strict_types=1);

namespace AqTide\Core\Data;

use AqTide\Core\Database\Database;
use JsonException;
use RuntimeException;

/**
 * AqTide 数据订阅与 Outbox 服务。
 *
 * 业务模块只发布明确允许对外传播的 Topic；本服务将事件写入 Outbox，
 * Search、AI 索引、外部连接器等消费者以后从 Outbox 安全消费。
 */
final class Subscription
{
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * 创建数据订阅。
     */
    public function create(string $name, string $topic, string $target): void
    {
        // ==================== 开始：数据订阅创建 ====================
        $name = trim($name);
        $topic = $this->normalizeTopic($topic);
        $target = trim($target);

        if ($name === '' || mb_strlen($name) > 128) {
            throw new RuntimeException('数据订阅名称不能为空且不能超过 128 个字符。');
        }
        if ($target === '' || mb_strlen($target) > 191) {
            throw new RuntimeException('数据订阅目标不能为空且不能超过 191 个字符。');
        }

        $table = $this->table('data_subscriptions');
        $now = $this->now();
        $sql = sprintf(
            'INSERT INTO %s (name, topic, target, status, created_at, updated_at) '
            . 'VALUES (:name, :topic, :target, :status, :created_at, :updated_at)',
            $table
        );
        $this->database->query()->execute($sql, [
            ':name' => $name,
            ':topic' => $topic,
            ':target' => $target,
            ':status' => 'active',
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        // ==================== 结束：数据订阅创建 ====================
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $sql = sprintf(
            'SELECT id, name, topic, target, status, created_at, updated_at FROM %s ORDER BY id ASC',
            $this->table('data_subscriptions')
        );

        return $this->database->query()->all($sql);
    }

    /**
     * 发布一个可订阅数据事件。
     *
     * @param array<string, mixed> $payload
     */
    public function publish(string $topic, array $payload): int
    {
        // ==================== 开始：数据事件发布 ====================
        $topic = $this->normalizeTopic($topic);
        try {
            $json = json_encode(
                $payload,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException $exception) {
            throw new RuntimeException('数据订阅 Payload 无法编码为 JSON。', 0, $exception);
        }

        $subscriptionsTable = $this->table('data_subscriptions');
        $subscriptions = $this->database->query()->all(
            sprintf(
                'SELECT id, target FROM %s WHERE status = :status AND (topic = :topic OR topic = :wildcard)',
                $subscriptionsTable
            ),
            [
                ':status' => 'active',
                ':topic' => $topic,
                ':wildcard' => '*',
            ]
        );

        if ($subscriptions === []) {
            return 0;
        }

        $outboxTable = $this->table('data_outbox');
        $now = $this->now();
        $created = 0;
        foreach ($subscriptions as $subscription) {
            $eventId = 'evt_' . bin2hex(random_bytes(16));
            $sql = sprintf(
                'INSERT INTO %s '
                . '(event_id, subscription_id, topic, target, payload, status, attempts, available_at, created_at, updated_at) '
                . 'VALUES (:event_id, :subscription_id, :topic, :target, :payload, :status, :attempts, :available_at, :created_at, :updated_at)',
                $outboxTable
            );
            $this->database->query()->execute($sql, [
                ':event_id' => $eventId,
                ':subscription_id' => (int) $subscription['id'],
                ':topic' => $topic,
                ':target' => (string) $subscription['target'],
                ':payload' => $json,
                ':status' => 'pending',
                ':attempts' => 0,
                ':available_at' => $now,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
            $created++;
        }

        return $created;
        // ==================== 结束：数据事件发布 ====================
    }

    /**
     * 返回等待消费的 Outbox 项。
     *
     * @return list<array<string, mixed>>
     */
    public function pending(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $sql = sprintf(
            'SELECT id, event_id, subscription_id, topic, target, payload, status, attempts, available_at '
            . 'FROM %s WHERE status = :status AND available_at <= :now ORDER BY id ASC LIMIT %d',
            $this->table('data_outbox'),
            $limit
        );

        return $this->database->query()->all($sql, [
            ':status' => 'pending',
            ':now' => $this->now(),
        ]);
    }

    public function markDelivered(int $id): void
    {
        $sql = sprintf(
            'UPDATE %s SET status = :status, updated_at = :updated_at WHERE id = :id',
            $this->table('data_outbox')
        );
        $this->database->query()->execute($sql, [
            ':status' => 'delivered',
            ':updated_at' => $this->now(),
            ':id' => $id,
        ]);
    }

    public function markFailed(int $id, int $retryAfterSeconds = 60): void
    {
        // ==================== 开始：Outbox 失败重试 ====================
        $row = $this->database->query()->first(
            sprintf('SELECT attempts FROM %s WHERE id = :id', $this->table('data_outbox')),
            [':id' => $id]
        );
        if ($row === null) {
            throw new RuntimeException('Outbox 项不存在。');
        }

        $attempts = (int) ($row['attempts'] ?? 0) + 1;
        $status = $attempts >= 5 ? 'failed' : 'pending';
        $availableAt = date('Y-m-d H:i:s', time() + max(5, $retryAfterSeconds));

        $sql = sprintf(
            'UPDATE %s SET attempts = :attempts, status = :status, available_at = :available_at, '
            . 'updated_at = :updated_at WHERE id = :id',
            $this->table('data_outbox')
        );
        $this->database->query()->execute($sql, [
            ':attempts' => $attempts,
            ':status' => $status,
            ':available_at' => $availableAt,
            ':updated_at' => $this->now(),
            ':id' => $id,
        ]);
        // ==================== 结束：Outbox 失败重试 ====================
    }

    private function normalizeTopic(string $topic): string
    {
        $topic = trim($topic);
        if ($topic === '*') {
            return $topic;
        }
        if (preg_match('/^[a-z][a-z0-9._:-]{1,190}$/', $topic) !== 1) {
            throw new RuntimeException('数据订阅 Topic 格式非法。');
        }

        return $topic;
    }

    private function table(string $name): string
    {
        return $this->database->adapter()->quote($this->database->prefix() . $name);
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
