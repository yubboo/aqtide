<?php
declare(strict_types=1);

namespace AqTide\Core\Setting;

use AqTide\Core\Config;
use AqTide\Core\Database\Database;
use InvalidArgumentException;

/**
 * 站点设置平台。
 *
 * 设置键、默认值和校验规则集中在此处；调用方只能读写已声明的字段，
 * 不会把任意键名或未经校验的值直接带入数据库。
 */
final class Settings
{
    /** @var array<string, array<string, mixed>> */
    private const FIELDS = [
        'site.name' => [
            'type' => 'text',
            'required' => true,
            'max_length' => 120,
        ],
        'site.url' => [
            'type' => 'url',
            'required' => false,
            'max_length' => 2048,
        ],
        'site.auth_footer_url' => [
            'type' => 'text',
            'required' => false,
            'max_length' => 2048,
        ],
        'site.locale' => [
            'type' => 'select',
            'required' => true,
            'options' => ['zh-CN', 'zh-TW', 'en-US'],
        ],
    ];

    public function __construct(
        private readonly Database $database,
        private readonly Config $config
    ) {
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function fields(): array
    {
        return self::FIELDS;
    }

    /**
     * @return array<string, string>
     */
    public function values(): array
    {
        $values = $this->defaults();
        $keys = array_keys(self::FIELDS);
        $placeholders = [];
        $parameters = [];
        foreach ($keys as $index => $key) {
            $placeholder = ':key_' . $index;
            $placeholders[] = $placeholder;
            $parameters[$placeholder] = $key;
        }

        $table = $this->database->adapter()->quote($this->database->prefix() . 'settings');
        $rows = $this->database->query()->all(
            "SELECT setting_key, setting_value FROM {$table} WHERE setting_key IN ("
            . implode(',', $placeholders)
            . ')',
            $parameters
        );

        foreach ($rows as $row) {
            $key = $row['setting_key'] ?? null;
            $value = $row['setting_value'] ?? null;
            if (is_string($key) && array_key_exists($key, self::FIELDS) && is_scalar($value)) {
                $values[$key] = (string) $value;
            }
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    public function save(array $input): array
    {
        $values = $this->normalize($input);
        $table = $this->database->adapter()->quote($this->database->prefix() . 'settings');
        $storedKeys = $this->storedKeys();

        foreach ($values as $key => $value) {
            if (isset($storedKeys[$key])) {
                $this->database->query()->execute(
                    "UPDATE {$table} SET setting_value = :value WHERE setting_key = :key",
                    [':key' => $key, ':value' => $value]
                );
                continue;
            }

            $this->database->query()->execute(
                "INSERT INTO {$table} (setting_key, setting_value, autoload) VALUES (:key, :value, 1)",
                [':key' => $key, ':value' => $value]
            );
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function normalize(array $input): array
    {
        foreach (array_keys($input) as $key) {
            if (!is_string($key) || !array_key_exists($key, self::FIELDS)) {
                throw new InvalidArgumentException('设置项不存在或不可修改。');
            }
        }

        $values = [];
        foreach (self::FIELDS as $key => $field) {
            $value = $input[$key] ?? $this->defaults()[$key];
            if (!is_scalar($value)) {
                throw new InvalidArgumentException('设置值格式无效。');
            }

            $value = trim((string) $value);
            $maxLength = (int) ($field['max_length'] ?? 0);
            if ($maxLength > 0 && mb_strlen($value, 'UTF-8') > $maxLength) {
                throw new InvalidArgumentException('设置值超出允许长度。');
            }
            if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
                throw new InvalidArgumentException('设置值包含无效字符。');
            }
            if (($field['required'] ?? false) && $value === '') {
                throw new InvalidArgumentException('请填写必填设置项。');
            }

            if ($key === 'site.url' && $value !== '') {
                $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
                if (
                    filter_var($value, FILTER_VALIDATE_URL) === false
                    || !in_array($scheme, ['http', 'https'], true)
                ) {
                    throw new InvalidArgumentException('站点地址必须是有效的 HTTP 或 HTTPS 地址。');
                }
            }
            if ($key === 'site.auth_footer_url' && $value !== '' && !$this->isSafeLink($value)) {
                throw new InvalidArgumentException('认证页右侧链接必须是站内路径或有效的 HTTP/HTTPS 地址。');
            }
            if ($key === 'site.locale' && !in_array($value, $field['options'], true)) {
                throw new InvalidArgumentException('不支持的站点语言。');
            }

            $values[$key] = $value;
        }

        return $values;
    }

    /**
     * @return array<string, bool>
     */
    private function storedKeys(): array
    {
        $keys = array_keys(self::FIELDS);
        $placeholders = [];
        $parameters = [];
        foreach ($keys as $index => $key) {
            $placeholder = ':key_' . $index;
            $placeholders[] = $placeholder;
            $parameters[$placeholder] = $key;
        }

        $table = $this->database->adapter()->quote($this->database->prefix() . 'settings');
        $rows = $this->database->query()->all(
            "SELECT setting_key FROM {$table} WHERE setting_key IN (" . implode(',', $placeholders) . ')',
            $parameters
        );

        $stored = [];
        foreach ($rows as $row) {
            $key = $row['setting_key'] ?? null;
            if (is_string($key)) {
                $stored[$key] = true;
            }
        }

        return $stored;
    }

    /**
     * @return array<string, string>
     */
    private function defaults(): array
    {
        return [
            'site.name' => (string) $this->config->get('app.name', 'AqTide'),
            'site.url' => (string) $this->config->get('site.url', ''),
            'site.auth_footer_url' => '',
            'site.locale' => (string) $this->config->get('app.locale', 'zh-CN'),
        ];
    }

    private function isSafeLink(string $value): bool
    {
        if (preg_match('#^/(?!/)[^\x00-\x1F\x7F]*$#', $value) === 1) {
            return true;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && in_array($scheme, ['http', 'https'], true);
    }
}
