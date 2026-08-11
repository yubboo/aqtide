<?php
declare(strict_types=1);

namespace AqTide\Core\Unit;

/**
 * AqDIY Area 基础注册器。
 */
final class AreaManager
{
    /** @var array<string, array<string, mixed>> */
    private array $areas = [];

    /** @param array<string, mixed> $definition */
    public function register(string $name, array $definition): void
    {
        $this->areas[$name] = $definition;
    }

    /** @return array<string, mixed>|null */
    public function get(string $name): ?array
    {
        return $this->areas[$name] ?? null;
    }
}
