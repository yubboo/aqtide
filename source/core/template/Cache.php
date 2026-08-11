<?php
declare(strict_types=1);

namespace AqTide\Core\Template;

/**
 * AqTpl 编译缓存管理器。
 */
final class Cache
{
    public function __construct(
        private readonly string $directory,
        private readonly string $appVersion,
        private readonly string $compilerVersion,
        private readonly bool $development = false
    ) {
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }
    }

    /**
     * @return array{php:string, meta:string}
     */
    public function paths(string $theme, string $logical): array
    {
        $key = hash(
            'sha256',
            $theme . '|' . $logical . '|' . $this->appVersion . '|' . $this->compilerVersion
        );

        $folder = rtrim($this->directory, '/') . '/' . substr($key, 0, 2);
        if (!is_dir($folder)) {
            @mkdir($folder, 0775, true);
        }

        return [
            'php' => $folder . '/' . $key . '.php',
            'meta' => $folder . '/' . $key . '.meta.php',
        ];
    }

    public function valid(string $php, string $meta): bool
    {
        if (!is_file($php) || !is_file($meta)) {
            return false;
        }

        if (!$this->development) {
            return true;
        }

        $metadata = require $meta;
        if (!is_array($metadata) || !isset($metadata['dependencies'])) {
            return false;
        }

        foreach ($metadata['dependencies'] as $file => $mtime) {
            if (!is_file((string) $file) || (int) @filemtime((string) $file) !== (int) $mtime) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, int> $dependencies
     */
    public function write(string $php, string $meta, string $compiled, array $dependencies): void
    {
        file_put_contents($php, $compiled, LOCK_EX);

        $metadata = '<?php' . PHP_EOL
            . 'declare(strict_types=1);' . PHP_EOL
            . 'return ' . var_export([
                'compiler' => $this->compilerVersion,
                'app' => $this->appVersion,
                'dependencies' => $dependencies,
                'compiled_at' => time(),
            ], true) . ';' . PHP_EOL;

        file_put_contents($meta, $metadata, LOCK_EX);
    }
}
