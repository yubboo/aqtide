<?php
declare(strict_types=1);

/**
 * AqTide 0.1.85 后台 Settings Platform 回归测试。
 *
 * 使用内存 PDO 替身验证设置字段白名单、跨数据库通用的读写路径与输入校验，
 * 不依赖真实数据库服务。
 */

use AqTide\Core\Config;
use AqTide\Core\Application;
use AqTide\Core\Database\Adapter;
use AqTide\Core\Database\Connection;
use AqTide\Core\Database\Database;
use AqTide\Core\Setting\Settings;

$root = dirname(__DIR__);
require $root . '/autoload.php';

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $value, ?string $encoding = null): int
    {
        unset($encoding);
        return strlen($value);
    }
}

final class SettingsTestPdo extends PDO
{
    /** @var array<string, string> */
    public array $settings = [];

    public function __construct()
    {
    }

    #[\ReturnTypeWillChange]
    public function prepare($query, $options = [])
    {
        return new SettingsTestStatement($this, (string) $query);
    }
}

final class SettingsTestStatement extends PDOStatement
{
    /** @var list<array<string, string>> */
    private array $rows = [];
    private int $affected = 0;

    public function __construct(
        private readonly SettingsTestPdo $pdo,
        private readonly string $sql
    ) {
    }

    #[\ReturnTypeWillChange]
    public function execute($params = null)
    {
        $parameters = is_array($params) ? $params : [];
        $this->rows = [];
        $this->affected = 0;

        if (str_starts_with($this->sql, 'SELECT setting_key, setting_value')) {
            foreach ($parameters as $key) {
                if (is_string($key) && array_key_exists($key, $this->pdo->settings)) {
                    $this->rows[] = [
                        'setting_key' => $key,
                        'setting_value' => $this->pdo->settings[$key],
                    ];
                }
            }
            return true;
        }

        if (str_starts_with($this->sql, 'SELECT setting_key FROM')) {
            foreach ($parameters as $key) {
                if (is_string($key) && array_key_exists($key, $this->pdo->settings)) {
                    $this->rows[] = ['setting_key' => $key];
                }
            }
            return true;
        }

        if (str_starts_with($this->sql, 'UPDATE ')) {
            $key = $parameters[':key'] ?? '';
            if (is_string($key) && array_key_exists($key, $this->pdo->settings)) {
                $this->pdo->settings[$key] = (string) ($parameters[':value'] ?? '');
                $this->affected = 1;
            }
            return true;
        }

        if (str_starts_with($this->sql, 'INSERT ')) {
            $key = $parameters[':key'] ?? '';
            if (is_string($key) && $key !== '') {
                $this->pdo->settings[$key] = (string) ($parameters[':value'] ?? '');
                $this->affected = 1;
            }
            return true;
        }

        return true;
    }

    #[\ReturnTypeWillChange]
    public function fetchAll($mode = null, ...$args)
    {
        unset($mode, $args);
        return $this->rows;
    }

    #[\ReturnTypeWillChange]
    public function rowCount()
    {
        return $this->affected;
    }
}

$errors = [];
$config = new Config($root);
$database = new Database($config);
$pdo = new SettingsTestPdo();
$pdo->settings = [
    'site.name' => '旧站点',
    'site.url' => 'https://old.example.com',
    'site.locale' => 'zh-CN',
];

$reflection = new ReflectionClass($database);
$connection = $reflection->getProperty('connection');
$connection->setValue($database, new Connection($pdo));
$adapter = $reflection->getProperty('adapter');
$adapter->setValue($database, new Adapter('mysql'));

$settings = new Settings($database, $config);
$values = $settings->values();
if (($values['site.name'] ?? '') !== '旧站点' || ($values['site.url'] ?? '') !== 'https://old.example.com') {
    $errors[] = 'Settings Platform 没有正确读取已保存的站点设置。';
}

$saved = $settings->save([
    'site.name' => '新站点',
    'site.url' => 'https://new.example.com',
    'site.auth_footer_url' => '/about',
    'site.locale' => 'en-US',
]);
if (
    ($saved['site.name'] ?? '') !== '新站点'
    || ($pdo->settings['site.url'] ?? '') !== 'https://new.example.com'
    || ($pdo->settings['site.auth_footer_url'] ?? '') !== '/about'
    || ($pdo->settings['site.locale'] ?? '') !== 'en-US'
) {
    $errors[] = 'Settings Platform 没有正确保存受控设置字段。';
}

$app = Application::create($root);
$app->container()->set(Database::class, $database);
$app->boot();
$context = $app->publicContext();
if (
    ($context['site']['name'] ?? '') !== '新站点'
    || ($context['site']['url'] ?? '') !== 'https://new.example.com'
    || ($context['site']['auth_footer_url'] ?? '') !== '/about'
    || ($context['locale']['code'] ?? '') !== 'en-US'
) {
    $errors[] = '持久化设置没有在新的应用请求中生效。';
}

foreach ([
    ['site.name' => '新站点', 'site.url' => 'ftp://example.com', 'site.locale' => 'zh-CN'],
    ['site.name' => '新站点', 'site.url' => '', 'site.locale' => 'fr-FR'],
    ['site.name' => '新站点', 'site.url' => '', 'site.auth_footer_url' => 'javascript:alert(1)', 'site.locale' => 'zh-CN'],
    ['site.name' => '新站点', 'site.url' => '', 'site.locale' => 'zh-CN', 'system.secret' => 'x'],
] as $invalid) {
    try {
        $settings->save($invalid);
        $errors[] = 'Settings Platform 接受了无效或未声明的设置字段。';
    } catch (InvalidArgumentException) {
        // 预期行为。
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "后台 Settings Platform 检查通过。\n");
