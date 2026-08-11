<?php
declare(strict_types=1);

namespace AqTide\Core;

/**
 * AqTide 事件与 Hook 调度器。
 */
final class Event
{
    /** @var array<string, list<callable>> */
    private array $listeners = [];

    public function listen(string $name, callable $listener): void
    {
        $this->listeners[$name][] = $listener;
    }

    /**
     * 派发事件并返回监听器结果。
     *
     * @return list<mixed>
     */
    public function dispatch(string $name, mixed ...$payload): array
    {
        // ===== 事件派发：开始 =====
        $results = [];
        foreach ($this->listeners[$name] ?? [] as $listener) {
            $results[] = $listener(...$payload);
        }

        return $results;
        // ===== 事件派发：结束 =====
    }

    /**
     * 渲染模板 Hook，只有字符串结果会拼接输出。
     */
    public function renderHook(string $name): string
    {
        $output = '';
        foreach ($this->dispatch($name) as $result) {
            if (is_string($result)) {
                $output .= $result;
            }
        }

        return $output;
    }
}
