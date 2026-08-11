<?php
declare(strict_types=1);

namespace AqTide\Core\Template;

/**
 * AqTpl 统一渲染入口。
 */
final class Template
{
    public function __construct(
        private readonly Loader $loader,
        private readonly Compiler $compiler,
        private readonly Cache $cache,
        private readonly Runtime $runtime
    ) {
        $this->runtime->bindTemplate($this);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function render(string $logical, array $context = []): string
    {
        // ===== 编译缓存定位：开始 =====
        $paths = $this->cache->paths($this->loader->activeTheme(), $logical);

        if (!$this->cache->valid($paths['php'], $paths['meta'])) {
            $result = $this->compiler->compile($logical);
            $this->cache->write(
                $paths['php'],
                $paths['meta'],
                $result['code'],
                $result['dependencies']
            );
        }
        // ===== 编译缓存定位：结束 =====

        // ===== 编译模板执行：开始 =====
        $runtime = $this->runtime;
        ob_start();

        try {
            include $paths['php'];
            return (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
        // ===== 编译模板执行：结束 =====
    }
}
