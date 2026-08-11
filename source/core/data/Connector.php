<?php
declare(strict_types=1);

namespace AqTide\Core\Data;

/**
 * AqTide 外部数据连接器契约。
 *
 * Discuz / UCenter、WordPress 或其他系统以后都通过连接器进入 AqTide，
 * Core 不直接认识第三方数据库表名与历史字段。
 */
interface Connector
{
    /**
     * 返回稳定连接器 ID，例如 aqtide-native、discuz-x、wordpress。
     */
    public function id(): string;

    /**
     * 返回面向管理员的连接器名称。
     */
    public function label(): string;

    /**
     * 返回连接器支持的能力。
     *
     * @return array{import:bool,export:bool,identity:bool}
     */
    public function capabilities(): array;

    /**
     * 探测外部数据源，不执行写入。
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function probe(array $config): array;
}
