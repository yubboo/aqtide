<?php
declare(strict_types=1);

namespace AqTide\Core\Http;

/**
 * AqTide HTTP 响应对象。
 */
final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        private string $content,
        private int $status = 200,
        private array $headers = ['Content-Type' => 'text/html; charset=UTF-8']
    ) {
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status);
    }

    public static function text(string $content, int $status = 200, string $contentType = 'text/plain; charset=UTF-8'): self
    {
        return new self($content, $status, ['Content-Type' => $contentType]);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        if (str_contains($location, "\r") || str_contains($location, "\n")) {
            throw new \InvalidArgumentException('重定向地址包含非法换行。');
        }

        return new self('', $status, [
            'Location' => $location,
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /** @param array<string, mixed>|list<mixed> $data */
    public static function json(array $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public function withHeader(string $name, string $value): self
    {
        if (str_contains($name, "\r") || str_contains($name, "\n") || str_contains($value, "\r") || str_contains($value, "\n")) {
            throw new \InvalidArgumentException('响应头包含非法换行。');
        }

        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    /** @param array<string, string> $headers */
    public function withHeaders(array $headers): self
    {
        $response = $this;
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    public function send(): void
    {
        // ===== HTTP 响应发送：开始 =====
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        echo $this->content;
        // ===== HTTP 响应发送：结束 =====
    }

    public function content(): string
    {
        return $this->content;
    }

    public function status(): int
    {
        return $this->status;
    }
}
