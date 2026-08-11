<?php
declare(strict_types=1);

namespace AqTide\Core\Identity;

use AqTide\Core\Database\Database;
use RuntimeException;

/**
 * AqTide 统一身份基础服务。
 *
 * 0.1.12 只建立两个稳定边界：
 * 1. 外部应用注册与凭据校验；
 * 2. 外部账号与 AqTide 本地 user_id 的映射。
 *
 * OAuth2 / OIDC、SSO Token 与跨站登录协议后续建立在本服务之上，
 * 不允许业务模块直接查询其他站点或身份中心数据库。
 */
final class Identity
{
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * 创建一个可连接 AqTide 身份系统的外部应用。
     * Secret 只在创建时返回明文，数据库只保存 Hash。
     *
     * @return array{app_key:string,secret:string}
     */
    public function createApplication(string $name, string $callbackUrl = ''): array
    {
        // ==================== 开始：身份应用创建 ====================
        $name = trim($name);
        $callbackUrl = trim($callbackUrl);
        if ($name === '' || mb_strlen($name) > 128) {
            throw new RuntimeException('身份应用名称不能为空且不能超过 128 个字符。');
        }
        if ($callbackUrl !== '' && !$this->validCallbackUrl($callbackUrl)) {
            throw new RuntimeException('身份应用 Callback URL 必须使用 http 或 https。');
        }

        $appKey = 'aqapp_' . bin2hex(random_bytes(8));
        $secret = bin2hex(random_bytes(32));
        $secretHash = password_hash($secret, PASSWORD_DEFAULT);
        if (!is_string($secretHash) || $secretHash === '') {
            throw new RuntimeException('身份应用 Secret Hash 创建失败。');
        }

        $now = $this->now();
        $sql = sprintf(
            'INSERT INTO %s (app_key, name, secret_hash, callback_url, status, created_at, updated_at) '
            . 'VALUES (:app_key, :name, :secret_hash, :callback_url, :status, :created_at, :updated_at)',
            $this->table('identity_apps')
        );
        $this->database->query()->execute($sql, [
            ':app_key' => $appKey,
            ':name' => $name,
            ':secret_hash' => $secretHash,
            ':callback_url' => $callbackUrl !== '' ? $callbackUrl : null,
            ':status' => 'active',
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return [
            'app_key' => $appKey,
            'secret' => $secret,
        ];
        // ==================== 结束：身份应用创建 ====================
    }

    public function verifyApplication(string $appKey, string $secret): bool
    {
        $row = $this->database->query()->first(
            sprintf(
                'SELECT secret_hash, status FROM %s WHERE app_key = :app_key',
                $this->table('identity_apps')
            ),
            [':app_key' => trim($appKey)]
        );

        if ($row === null || (string) ($row['status'] ?? '') !== 'active') {
            return false;
        }

        return password_verify($secret, (string) ($row['secret_hash'] ?? ''));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function applications(): array
    {
        $sql = sprintf(
            'SELECT id, app_key, name, callback_url, status, created_at, updated_at FROM %s ORDER BY id ASC',
            $this->table('identity_apps')
        );

        return $this->database->query()->all($sql);
    }

    /**
     * 建立第三方账号到 AqTide 本地用户的映射。
     */
    public function linkExternalIdentity(
        int $userId,
        string $provider,
        string $externalId,
        string $externalUsername = ''
    ): void {
        // ==================== 开始：外部身份绑定 ====================
        if ($userId < 1) {
            throw new RuntimeException('AqTide 用户 ID 无效。');
        }
        $provider = $this->normalizeProvider($provider);
        $externalId = trim($externalId);
        $externalUsername = trim($externalUsername);
        if ($externalId === '' || mb_strlen($externalId) > 191) {
            throw new RuntimeException('外部身份 ID 不能为空且不能超过 191 个字符。');
        }
        if (mb_strlen($externalUsername) > 191) {
            throw new RuntimeException('外部用户名不能超过 191 个字符。');
        }

        $user = $this->database->query()->first(
            sprintf('SELECT id FROM %s WHERE id = :id', $this->table('users')),
            [':id' => $userId]
        );
        if ($user === null) {
            throw new RuntimeException('要绑定的 AqTide 用户不存在。');
        }

        $existing = $this->database->query()->first(
            sprintf(
                'SELECT id, user_id FROM %s WHERE provider = :provider AND external_id = :external_id',
                $this->table('identity_links')
            ),
            [
                ':provider' => $provider,
                ':external_id' => $externalId,
            ]
        );

        $now = $this->now();
        if ($existing !== null) {
            if ((int) $existing['user_id'] !== $userId) {
                throw new RuntimeException('该外部身份已经绑定到其他 AqTide 用户。');
            }

            $this->database->query()->execute(
                sprintf(
                    'UPDATE %s SET external_username = :external_username, updated_at = :updated_at WHERE id = :id',
                    $this->table('identity_links')
                ),
                [
                    ':external_username' => $externalUsername !== '' ? $externalUsername : null,
                    ':updated_at' => $now,
                    ':id' => (int) $existing['id'],
                ]
            );
            return;
        }

        $this->database->query()->execute(
            sprintf(
                'INSERT INTO %s (user_id, provider, external_id, external_username, created_at, updated_at) '
                . 'VALUES (:user_id, :provider, :external_id, :external_username, :created_at, :updated_at)',
                $this->table('identity_links')
            ),
            [
                ':user_id' => $userId,
                ':provider' => $provider,
                ':external_id' => $externalId,
                ':external_username' => $externalUsername !== '' ? $externalUsername : null,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]
        );
        // ==================== 结束：外部身份绑定 ====================
    }

    public function findUserId(string $provider, string $externalId): ?int
    {
        $row = $this->database->query()->first(
            sprintf(
                'SELECT user_id FROM %s WHERE provider = :provider AND external_id = :external_id',
                $this->table('identity_links')
            ),
            [
                ':provider' => $this->normalizeProvider($provider),
                ':external_id' => trim($externalId),
            ]
        );

        return $row === null ? null : (int) $row['user_id'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function linksForUser(int $userId): array
    {
        $sql = sprintf(
            'SELECT id, provider, external_id, external_username, created_at, updated_at '
            . 'FROM %s WHERE user_id = :user_id ORDER BY id ASC',
            $this->table('identity_links')
        );

        return $this->database->query()->all($sql, [':user_id' => $userId]);
    }

    private function normalizeProvider(string $provider): string
    {
        $provider = strtolower(trim($provider));
        if (preg_match('/^[a-z][a-z0-9._-]{1,63}$/', $provider) !== 1) {
            throw new RuntimeException('外部身份 Provider 格式非法。');
        }

        return $provider;
    }

    private function validCallbackUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    private function table(string $name): string
    {
        return $this->database->adapter()->quote($this->database->prefix() . $name);
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
