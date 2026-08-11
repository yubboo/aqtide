<?php
declare(strict_types=1);

namespace AqTide\Core;

/**
 * AqTide 基础日志器。
 *
 * 0.1.0 先提供安全、可读、无外部依赖的文件日志。
 */
final class Logger
{
    public function __construct(private readonly string $root)
    {
    }

    /**
     * 写入日志并对常见敏感字段自动脱敏。
     *
     * @param array<string, mixed> $context
     */
    public function log(string $level, string $message, array $context = []): void
    {
        // ===== 日志写入：开始 =====
        $directory = $this->root . '/storage/logs';
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $record = [
            'time' => date(DATE_ATOM),
            'level' => strtoupper($level),
            'message' => $message,
            'context' => $this->redact($context),
        ];

        @file_put_contents(
            $directory . '/application.log',
            json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
        // ===== 日志写入：结束 =====
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function redact(array $context): array
    {
        foreach ($context as $key => $value) {
            $normalized = strtolower((string) $key);
            if (preg_match('/password|secret|token|key/', $normalized) === 1) {
                $context[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $context[$key] = $this->redact($value);
            }
        }

        return $context;
    }
}
