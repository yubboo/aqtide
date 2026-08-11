<?php

declare(strict_types=1);

namespace AqTide\Core\Extension;

use AqTide\Core\Config;
use RuntimeException;

/**
 * AqTideEC（AEC）扩展中心客户端。
 *
 * 边界：只负责目录、更新元数据与 Package 下载，不负责解压和安装。
 */
final class StoreClient
{
    public function __construct(private readonly Config $config)
    {
    }

    public function configured(): bool
    {
        return trim((string) $this->config->get('extension_center.url', '')) !== '';
    }

    /** @return array<string, mixed> */
    public function meta(): array
    {
        return $this->requestJson('/api/v1/meta');
    }

    /** @return list<array<string, mixed>> */
    public function catalog(string $query = '', string $type = ''): array
    {
        $params = [];
        if ($query !== '') {
            $params['q'] = $query;
        }
        if ($type !== '') {
            $params['type'] = $type;
        }
        $response = $this->requestJson('/api/v1/extensions' . ($params ? '?' . http_build_query($params) : ''));
        $data = $response['data'] ?? [];
        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    /** @return array<string, mixed> */
    public function update(string $slug, string $currentVersion = '0.0.0'): array
    {
        $query = http_build_query([
            'current' => $currentVersion,
            'aqtide' => (string) $this->config->get('app.version', '0.1.39'),
            'php' => PHP_VERSION,
        ]);
        $response = $this->requestJson('/api/v1/extensions/' . rawurlencode($slug) . '/update?' . $query);
        $data = $response['data'] ?? [];
        if (!is_array($data)) {
            throw new RuntimeException('AEC 更新 API 返回格式无效。');
        }
        return $data;
    }

    /**
     * 将 AEC Package 流式下载到本地临时文件。
     */
    public function download(string $url, string $target, int $maxBytes = 62914560): void
    {
        $this->assertTrustedUrl($url);
        $directory = dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建扩展下载临时目录。');
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 20,
                'follow_location' => 0,
                'ignore_errors' => false,
                'header' => "User-Agent: AqTide/" . $this->config->get('app.version', '0.1.39') . " AEC-Client/1\r\nAccept: application/zip\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $input = @fopen($url, 'rb', false, $context);
        if (!is_resource($input)) {
            throw new RuntimeException('无法从 AEC 下载扩展包。');
        }
        $output = @fopen($target, 'wb');
        if (!is_resource($output)) {
            fclose($input);
            throw new RuntimeException('无法创建扩展包临时文件。');
        }

        try {
            $written = 0;
            while (!feof($input)) {
                $chunk = fread($input, 1024 * 1024);
                if ($chunk === false) {
                    throw new RuntimeException('读取 AEC Package 失败。');
                }
                $written += strlen($chunk);
                if ($written > $maxBytes) {
                    throw new RuntimeException('AEC Package 超过 AqTide 客户端下载限制。');
                }
                if ($chunk !== '' && fwrite($output, $chunk) === false) {
                    throw new RuntimeException('写入扩展包临时文件失败。');
                }
            }
        } catch (\Throwable $exception) {
            @unlink($target);
            throw $exception;
        } finally {
            fclose($input);
            fclose($output);
        }
    }

    /** @return array<string, mixed> */
    private function requestJson(string $path): array
    {
        $base = $this->baseUrl();
        $url = $base . '/' . ltrim($path, '/');
        $this->assertTrustedUrl($url);
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 8,
                'follow_location' => 0,
                'ignore_errors' => true,
                'header' => "User-Agent: AqTide/" . $this->config->get('app.version', '0.1.39') . " AEC-Client/1\r\nAccept: application/json\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $context);
        if (!is_string($body) || $body === '') {
            throw new RuntimeException('AEC 服务不可用或返回空响应。');
        }
        $status = self::httpStatus($http_response_header ?? []);
        $data = json_decode($body, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            throw new RuntimeException('AEC API 请求失败。');
        }
        return $data;
    }

    private function baseUrl(): string
    {
        $base = rtrim(trim((string) $this->config->get('extension_center.url', '')), '/');
        if ($base === '') {
            throw new RuntimeException('尚未配置 AqTideEC 扩展中心地址。');
        }
        $this->assertTrustedUrl($base);
        return $base;
    }

    private function assertTrustedUrl(string $url): void
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            throw new RuntimeException('AEC URL 无效。');
        }
        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        $local = in_array($host, ['127.0.0.1', 'localhost', '::1'], true) || str_ends_with($host, '.test');
        if ($scheme !== 'https' && !($scheme === 'http' && $local)) {
            throw new RuntimeException('生产 AEC 源必须使用 HTTPS；本地测试仅允许 localhost/.test 使用 HTTP。');
        }

        $base = trim((string) $this->config->get('extension_center.url', ''));
        if ($base !== '' && $url !== rtrim($base, '/')) {
            $baseParts = parse_url($base);
            if (!is_array($baseParts) || strtolower((string) ($baseParts['host'] ?? '')) !== $host) {
                throw new RuntimeException('AEC Package 下载地址必须与扩展中心同源。');
            }
        }
    }

    /** @param list<string> $headers */
    private static function httpStatus(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $match) === 1) {
                return (int) $match[1];
            }
        }
        return 0;
    }
}
