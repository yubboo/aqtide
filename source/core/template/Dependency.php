<?php
declare(strict_types=1);

namespace AqTide\Core\Template;

/**
 * AqTpl 编译依赖记录器。
 */
final class Dependency
{
    /** @var array<string, int> */
    private array $files = [];

    public function add(string $file): void
    {
        $this->files[$file] = (int) (@filemtime($file) ?: 0);
    }

    /**
     * @return array<string, int>
     */
    public function all(): array
    {
        return $this->files;
    }
}
