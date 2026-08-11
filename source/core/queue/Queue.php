<?php
declare(strict_types=1);

namespace AqTide\Core\Queue;

/**
 * AqTide 文件队列基础实现。
 */
final class Queue
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function push(string $name, array $payload): string
    {
        $id = date('YmdHis') . '-' . bin2hex(random_bytes(6));
        $file = rtrim($this->directory, '/') . '/' . $id . '.json';

        file_put_contents(
            $file,
            json_encode(
                ['name' => $name, 'payload' => $payload, 'created_at' => time()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
            LOCK_EX
        );

        return $id;
    }
}
