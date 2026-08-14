<?php

declare(strict_types=1);

namespace AqTide\Core\Extension;

use AqTide\Core\Config;
use RuntimeException;
use ZipArchive;

/**
 * AEC Package 本地验证与安装器。
 *
 * 0.1.54 只安装 plugin / theme；其他 AEC 扩展类型先能被目录发现，但不提前创建未冻结的本地目录体系。
 */
final class PackageInstaller
{
    /** @var list<string> */
    private const INSTALLABLE_TYPES = ['plugin', 'theme'];

    public function __construct(
        private readonly string $root,
        private readonly Config $config,
        private readonly StoreClient $store
    ) {
    }

    /** @return array<string, mixed> */
    public function install(string $slug): array
    {
        // ==================== 开始：获取兼容 Package ====================
        $update = $this->store->update($slug, '0.0.0');
        if (($update['update_available'] ?? false) !== true) {
            throw new RuntimeException('AEC 没有返回当前 AqTide 可安装的兼容版本。');
        }
        $extension = $update['extension'] ?? null;
        $package = $update['package'] ?? null;
        if (!is_array($extension) || !is_array($package)) {
            throw new RuntimeException('AEC Package 元数据不完整。');
        }

        $tmp = $this->root . '/storage/temp/aec-' . bin2hex(random_bytes(10)) . '.zip';
        $this->store->download((string) ($package['url'] ?? ''), $tmp);
        // ==================== 结束：获取兼容 Package ====================

        try {
            $manifest = $this->verify(
                $tmp,
                (string) ($extension['id'] ?? ''),
                (string) ($extension['type'] ?? ''),
                (string) ($update['version'] ?? ''),
                (string) ($package['sha256'] ?? ''),
                (string) ($package['signature'] ?? ''),
                (string) ($package['key_id'] ?? '')
            );
            $this->extractAndActivate($tmp, $manifest);
            return $manifest;
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function verify(
        string $zipPath,
        string $expectedId,
        string $expectedType,
        string $expectedVersion,
        string $expectedSha256,
        string $signature,
        string $keyId
    ): array {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('当前 PHP 缺少 ZipArchive，无法安装 AEC Package。');
        }
        if (!extension_loaded('sodium')) {
            throw new RuntimeException('当前 PHP 缺少 Sodium，无法验证 AEC Package 签名。');
        }
        $actualSha256 = hash_file('sha256', $zipPath);
        if (!is_string($actualSha256) || !hash_equals(strtolower($expectedSha256), strtolower($actualSha256))) {
            throw new RuntimeException('AEC Package SHA-256 校验失败。');
        }
        $configuredKeyId = trim((string) $this->config->get('extension_center.key_id', ''));
        if ($configuredKeyId === '' || !hash_equals($configuredKeyId, $keyId)) {
            throw new RuntimeException('AEC Package 签名 Key ID 与当前信任源不一致。');
        }
        if (!self::verifySignature(
            $actualSha256,
            $signature,
            (string) $this->config->get('extension_center.public_key', '')
        )) {
            throw new RuntimeException('AEC Package Ed25519 签名无效。');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('无法打开 AEC Package。');
        }
        try {
            if ($zip->numFiles < 1 || $zip->numFiles > 2000) {
                throw new RuntimeException('AEC Package 文件数量异常。');
            }
            $uncompressed = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                if (!is_array($stat)) {
                    throw new RuntimeException('无法读取 Package 文件信息。');
                }
                $name = (string) ($stat['name'] ?? '');
                self::validatePath($name);
                $uncompressed += (int) ($stat['size'] ?? 0);
                if ($uncompressed > 157286400) {
                    throw new RuntimeException('AEC Package 解压体积超过限制。');
                }
                if (self::isSymlink($zip, $index)) {
                    throw new RuntimeException('AEC Package 禁止符号链接。');
                }
            }
            $json = $zip->getFromName('manifest.json');
            if (!is_string($json) || $json === '') {
                throw new RuntimeException('AEC Package 缺少 manifest.json。');
            }
            $manifest = json_decode($json, true);
            if (!is_array($manifest)) {
                throw new RuntimeException('AEC Package manifest.json 无效。');
            }
            $id = (string) ($manifest['id'] ?? '');
            $type = (string) ($manifest['type'] ?? '');
            $version = (string) ($manifest['version'] ?? '');
            if (
                (int) ($manifest['schema'] ?? 0) !== 1
                || !hash_equals($expectedId, $id)
                || !hash_equals($expectedType, $type)
                || !hash_equals($expectedVersion, $version)
            ) {
                throw new RuntimeException('AEC Package Manifest 与中心元数据不一致。');
            }
            if (preg_match('/^[a-z0-9][a-z0-9.-]{2,127}$/', $id) !== 1 || !str_contains($id, '.')) {
                throw new RuntimeException('AEC Package ID 无效。');
            }
            if (!in_array($type, self::INSTALLABLE_TYPES, true)) {
                throw new RuntimeException('AqTide 0.1.54 暂未开放该 AEC 扩展类型的本地安装：' . $type);
            }
            if ($type === 'plugin' && $zip->locateName('plugin.php') === false) {
                throw new RuntimeException('Plugin Package 根目录缺少 plugin.php。');
            }
            if ($type === 'theme') {
                self::scanThemePhp($zip);
                self::assertThemeDescriptor($zip);
            }
            return $manifest;
        } finally {
            $zip->close();
        }
    }

    public static function verifySignature(string $sha256, string $signatureBase64, string $publicKeyBase64): bool
    {
        if (!extension_loaded('sodium') || preg_match('/^[a-f0-9]{64}$/i', $sha256) !== 1) {
            return false;
        }
        $signature = base64_decode($signatureBase64, true);
        $public = base64_decode($publicKeyBase64, true);
        if (!is_string($signature) || !is_string($public)) {
            return false;
        }
        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return false;
        }
        return sodium_crypto_sign_verify_detached($signature, (string) hex2bin($sha256), $public);
    }

    /** @param array<string, mixed> $manifest */
    private function extractAndActivate(string $zipPath, array $manifest): void
    {
        $type = (string) $manifest['type'];
        $id = (string) $manifest['id'];
        $parent = $type === 'theme' ? $this->root . '/extensions/themes' : $this->root . '/extensions/plugins';
        $destination = $parent . '/' . $id;
        if (file_exists($destination)) {
            throw new RuntimeException('该扩展已经存在；0.1.54 暂不执行覆盖式更新，请先使用新站测试安装流程。');
        }
        $staging = $this->root . '/storage/temp/aec-install-' . bin2hex(random_bytes(10));
        if (!mkdir($staging, 0770, true) && !is_dir($staging)) {
            throw new RuntimeException('无法创建扩展安装暂存目录。');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            $this->removeTree($staging);
            throw new RuntimeException('无法打开 AEC Package。');
        }
        try {
            if (!$zip->extractTo($staging)) {
                throw new RuntimeException('AEC Package 解压失败。');
            }
        } catch (\Throwable $exception) {
            $zip->close();
            $this->removeTree($staging);
            throw $exception;
        }
        $zip->close();

        // AEC 包根 manifest.json 只负责包校验；激活后的主题目录只保留主题描述文件。
        if ($type === 'theme') {
            @unlink($staging . '/manifest.json');
        }

        if (!is_dir($parent) && !mkdir($parent, 0775, true) && !is_dir($parent)) {
            $this->removeTree($staging);
            throw new RuntimeException('扩展目录不可写。');
        }
        if (!rename($staging, $destination)) {
            $this->removeTree($staging);
            throw new RuntimeException('AEC Package 激活失败。');
        }
    }

    private static function validatePath(string $name): void
    {
        if ($name === '' || str_contains($name, "\0")) {
            throw new RuntimeException('Package 包含无效路径。');
        }
        $normalized = str_replace('\\', '/', $name);
        if (str_starts_with($normalized, '/') || preg_match('/^[A-Za-z]:\//', $normalized) === 1) {
            throw new RuntimeException('Package 禁止绝对路径。');
        }
        foreach (explode('/', trim($normalized, '/')) as $segment) {
            if ($segment === '..') {
                throw new RuntimeException('Package 禁止目录穿越。');
            }
        }
        $top = strtolower(explode('/', trim($normalized, '/'))[0] ?? '');
        if (in_array($top, ['source','install','public','config','storage','vendor','aq-config.php','app.php','autoload.php'], true)) {
            throw new RuntimeException('Package 包含 AqTide 保留系统路径：' . $top);
        }
        foreach (['.phar','.exe','.dll','.so','.dylib'] as $suffix) {
            if (str_ends_with(strtolower($normalized), $suffix)) {
                throw new RuntimeException('Package 禁止二进制/可执行制品。');
            }
        }
    }

    private static function isSymlink(ZipArchive $zip, int $index): bool
    {
        $opsys = 0;
        $attributes = 0;
        if (!$zip->getExternalAttributesIndex($index, $opsys, $attributes)) {
            return false;
        }
        return (($attributes >> 16) & 0xF000) === 0xA000;
    }

    private static function scanThemePhp(ZipArchive $zip): void
    {
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            $name = is_array($stat) ? (string) ($stat['name'] ?? '') : '';
            if (!str_ends_with(strtolower($name), '.php')) {
                continue;
            }
            $content = $zip->getFromIndex($index);
            if (is_string($content) && (str_contains($content, '<?php') || str_contains($content, '<?='))) {
                throw new RuntimeException('AEC Theme Package 禁止原生 PHP 标签：' . $name);
            }
        }
    }

    private static function assertThemeDescriptor(ZipArchive $zip): void
    {
        $descriptors = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            $name = is_array($stat) ? str_replace('\\', '/', (string) ($stat['name'] ?? '')) : '';
            if (preg_match('#^default_[A-Za-z0-9_-]+\.json$#', $name) === 1) {
                $descriptors[] = $name;
            }
        }

        if (count($descriptors) !== 1) {
            throw new RuntimeException('AEC Theme Package 必须且只能包含一个 default_*.json 主题描述文件。');
        }
    }

    private function removeTree(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($directory);
    }
}
