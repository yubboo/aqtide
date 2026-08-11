<?php
declare(strict_types=1);

namespace AqTide\Core\Unit;

/**
 * AqUnit 注册表。
 */
final class UnitRegistry
{
    /** @var array<string, array<string, mixed>> */
    private array $units = [];

    /** @param array<string, mixed> $definition */
    public function register(string $type, array $definition): void
    {
        $this->units[$type] = $definition;
    }

    /** @return array<string, mixed>|null */
    public function get(string $type): ?array
    {
        return $this->units[$type] ?? null;
    }
}
