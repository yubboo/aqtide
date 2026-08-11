<?php
declare(strict_types=1);

namespace AqTide\Core\Data;

use RuntimeException;

/**
 * AqTide 数据连接器注册中心。
 *
 * 这里只管理“连接器是谁”，具体导入映射由连接器和后续 Import Service 负责。
 */
final class ConnectorRegistry
{
    /** @var array<string, Connector> */
    private array $connectors = [];

    public function register(Connector $connector): void
    {
        // ==================== 开始：连接器注册 ====================
        $id = strtolower(trim($connector->id()));
        if (preg_match('/^[a-z][a-z0-9._-]{1,63}$/', $id) !== 1) {
            throw new RuntimeException('数据连接器 ID 格式非法。');
        }
        if (isset($this->connectors[$id])) {
            throw new RuntimeException('数据连接器已注册：' . $id);
        }

        $capabilities = $connector->capabilities();
        foreach (['import', 'export', 'identity'] as $capability) {
            if (!array_key_exists($capability, $capabilities) || !is_bool($capabilities[$capability])) {
                throw new RuntimeException('数据连接器能力声明无效：' . $capability);
            }
        }

        $this->connectors[$id] = $connector;
        // ==================== 结束：连接器注册 ====================
    }

    public function has(string $id): bool
    {
        return isset($this->connectors[strtolower(trim($id))]);
    }

    public function get(string $id): Connector
    {
        $normalized = strtolower(trim($id));
        if (!isset($this->connectors[$normalized])) {
            throw new RuntimeException('未注册的数据连接器：' . $normalized);
        }

        return $this->connectors[$normalized];
    }

    /**
     * @return array<string, array{label:string,capabilities:array{import:bool,export:bool,identity:bool}}>
     */
    public function describe(): array
    {
        $items = [];
        foreach ($this->connectors as $id => $connector) {
            $items[$id] = [
                'label' => $connector->label(),
                'capabilities' => $connector->capabilities(),
            ];
        }

        ksort($items);

        return $items;
    }
}
