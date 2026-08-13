<?php
declare(strict_types=1);

/**
 * AqTide 0.1.52 管理后台认证与 Dashboard 回归测试。
 *
 * 使用 SQLite 内存连接替代真实生产数据库，只验证应用层认证、Session、CSRF、
 * 限流、User Module 边界与后台模板；MySQL/PostgreSQL 真实 E2E 仍以实际部署测试为准。
 */

use AqTide\Core\Application;
use AqTide\Core\Cache\Cache as CacheContract;
use AqTide\Core\Cache\FileCache;
use AqTide\Core\Config;
use AqTide\Core\Database\Adapter;
use AqTide\Core\Database\Connection;
use AqTide\Core\Database\Database;
use AqTide\Core\Http\Request;
use AqTide\Core\Security\RateLimiter;

$root = dirname(__DIR__);

// 当前测试容器可能没有 mbstring；生产 Installer 会把它作为必需扩展检查。
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $value, ?string $encoding = null): int
    {
        unset($encoding);
        return strlen($value);
    }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $value, ?string $encoding = null): string
    {
        unset($encoding);
        return strtolower($value);
    }
}

require $root . '/autoload.php';

$errors = [];
$temp = sys_get_temp_dir() . '/aqtide-admin-test-' . bin2hex(random_bytes(6));
@mkdir($temp, 0775, true);

// ==================== 开始：Cache 原子限流 ====================
$cache = new FileCache($temp . '/cache');
$limiter = new RateLimiter($cache);
if (!$limiter->allow('login:test', 2, 60) || !$limiter->allow('login:test', 2, 60)) {
    $errors[] = 'RateLimiter 在限制次数内错误拒绝请求。';
}
if ($limiter->allow('login:test', 2, 60)) {
    $errors[] = 'RateLimiter 没有在第三次请求时触发限制。';
}
$limiter->reset('login:test', 60);
if (!$limiter->allow('login:test', 2, 60)) {
    $errors[] = 'RateLimiter reset 后没有恢复。';
}
// ==================== 结束：Cache 原子限流 ====================

// ==================== 开始：内存用户数据库 ====================
final class AdminTestPdo extends PDO
{
    /** @var array<int, array<string, mixed>> */
    public array $users = [];

    public function __construct()
    {
    }

    #[\ReturnTypeWillChange]
    public function prepare($query, $options = [])
    {
        return new AdminTestStatement($this, (string) $query);
    }

    #[\ReturnTypeWillChange]
    public function query($query, ...$fetchModeArgs)
    {
        $statement = new AdminTestStatement($this, (string) $query);
        $statement->execute();
        return $statement;
    }
}

final class AdminTestStatement extends PDOStatement
{
    /** @var array<string, mixed>|null */
    private ?array $row = null;
    private int $affected = 0;

    public function __construct(
        private readonly AdminTestPdo $pdo,
        private readonly string $sql
    ) {
    }

    #[\ReturnTypeWillChange]
    public function execute($params = null)
    {
        $parameters = is_array($params) ? $params : [];
        $this->row = null;
        $this->affected = 0;

        if (str_starts_with($this->sql, 'SELECT 1')) {
            $this->row = ['1' => 1];
            return true;
        }

        if (str_contains($this->sql, 'COUNT(*) AS total')) {
            $this->row = ['total' => count($this->pdo->users)];
            return true;
        }

        if (str_contains($this->sql, 'WHERE username = :login OR email = :login')) {
            $login = (string) ($parameters[':login'] ?? '');
            foreach ($this->pdo->users as $user) {
                if ($user['username'] === $login || $user['email'] === $login) {
                    $this->row = $user;
                    break;
                }
            }
            return true;
        }

        if (str_contains($this->sql, 'WHERE id = :id LIMIT 1')) {
            $id = (int) ($parameters[':id'] ?? 0);
            $this->row = $this->pdo->users[$id] ?? null;
            return true;
        }

        if (str_starts_with($this->sql, 'UPDATE ') && str_contains($this->sql, 'password_hash = :hash')) {
            $id = (int) ($parameters[':id'] ?? 0);
            if (isset($this->pdo->users[$id])) {
                $this->pdo->users[$id]['password_hash'] = (string) ($parameters[':hash'] ?? '');
                $this->affected = 1;
            }
            return true;
        }

        return true;
    }

    #[\ReturnTypeWillChange]
    public function fetch($mode = null, $cursorOrientation = null, $cursorOffset = null)
    {
        return $this->row ?? false;
    }

    #[\ReturnTypeWillChange]
    public function fetchColumn($column = 0)
    {
        if ($this->row === null) {
            return false;
        }
        $values = array_values($this->row);
        return $values[(int) $column] ?? false;
    }

    #[\ReturnTypeWillChange]
    public function rowCount()
    {
        return $this->affected;
    }
}

$pdo = new AdminTestPdo();
$pdo->users[1] = [
    'id' => 1,
    'username' => 'admin',
    'email' => 'admin@example.com',
    'password_hash' => password_hash('Correct-Password-123!', PASSWORD_DEFAULT),
    'role' => 'administrator',
    'status' => 'active',
    'created_at' => date('Y-m-d H:i:s'),
    'updated_at' => date('Y-m-d H:i:s'),
];
$pdo->users[2] = [
    'id' => 2,
    'username' => 'super-admin',
    'email' => 'super-admin@example.com',
    'password_hash' => password_hash('Super-Password-123!', PASSWORD_DEFAULT),
    'role' => 'super_administrator',
    'status' => 'active',
    'created_at' => date('Y-m-d H:i:s'),
    'updated_at' => date('Y-m-d H:i:s'),
];

$config = new Config($root);
$database = new Database($config);
$reflection = new ReflectionClass($database);
$connectionProperty = $reflection->getProperty('connection');
$connectionProperty->setValue($database, new Connection($pdo));
$adapterProperty = $reflection->getProperty('adapter');
$adapterProperty->setValue($database, new Adapter('mysql'));
// ==================== 结束：内存用户数据库 ====================

// ==================== 开始：真实后台路由认证 ====================
$_SESSION = [];
$app = Application::create($root);
$app->container()->set(Database::class, $database);
$app->container()->set(CacheContract::class, $cache);
$app->boot();

$adminHome = $app->router()->url('admin.home');
$adminSession = $app->router()->url('admin.api.session');
$adminLogin = $app->router()->url('admin.api.login');
$adminLogout = $app->router()->url('admin.api.logout');
$adminDashboard = $app->router()->url('admin.api.dashboard');

if ($adminHome !== '/aq-admin' || $adminSession !== '/aq-admin/api/session') {
    $errors[] = '后台默认入口或会话 API 没有使用唯一的 /aq-admin 前缀。';
}

$response = $app->router()->dispatch(new Request('GET', $adminHome));
if (
    $response->status() !== 200
    || !str_contains($response->content(), 'data-admin-entry="/aq-admin"')
    || !str_contains($response->content(), '/static/admin/admin.js')
) {
    $errors[] = 'Vue 后台壳没有按默认后台入口正确渲染。';
}

if (
    !is_file($root . '/source/app/admin/views/app.php')
    || is_file($root . '/extensions/themes/default/views/admin/app.php')
) {
    $errors[] = 'Vue 后台壳没有保持在核心 Admin 目录，或仍然错误地落在主题目录。';
}

$response = $app->router()->dispatch(new Request('GET', $adminSession));
if ($response->status() !== 200 || !str_contains($response->content(), '"authenticated":false') || !str_contains($response->content(), '"csrf":')) {
    $errors[] = '未登录 Vue 后台会话接口没有返回登录状态和 CSRF。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminLogin,
    [],
    ['_token' => $token, 'login' => 'admin', 'password' => 'wrong-password'],
    [],
    ['REMOTE_ADDR' => '127.0.0.1']
));
if ($response->status() !== 422 || !str_contains($response->content(), '账号、密码或管理员权限不正确')) {
    $errors[] = 'Vue 后台错误密码没有返回统一管理员登录失败提示。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminLogin,
    [],
    ['_token' => $token, 'login' => 'admin@example.com', 'password' => 'Correct-Password-123!'],
    [],
    ['REMOTE_ADDR' => '127.0.0.1']
));
if ($response->status() !== 200 || !str_contains($response->content(), 'admin@example.com')) {
    $errors[] = '正确管理员凭据没有完成 Vue 后台登录。';
}

$response = $app->router()->dispatch(new Request('GET', $adminDashboard));
if ($response->status() !== 200 || !str_contains($response->content(), '"dashboard"') || !str_contains($response->content(), '"user_count":2')) {
    $errors[] = '管理员登录后 Vue Dashboard API 没有正确返回数据。';
}

$response = $app->router()->dispatch(new Request('GET', '/'));
if (
    $response->status() !== 200
    || !str_contains($response->content(), 'aq-user-menu')
    || !str_contains($response->content(), 'href="/user"')
    || !str_contains($response->content(), 'href="/aq-admin"')
) {
    $errors[] = '管理员登录后，前台导航没有显示个人中心和后台管理入口。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminLogout,
    [],
    ['_token' => $token],
    [],
    ['REMOTE_ADDR' => '127.0.0.1']
));
if ($response->status() !== 200 || !str_contains($response->content(), '"authenticated":false')) {
    $errors[] = 'Vue 后台安全退出没有正确清理会话。';
}

$response = $app->router()->dispatch(new Request('GET', $adminSession));
if ($response->status() !== 200 || !str_contains($response->content(), '"authenticated":false')) {
    $errors[] = '退出后 Vue 后台会话仍处于已登录状态。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminLogin,
    [],
    ['_token' => $token, 'login' => 'super-admin', 'password' => 'Super-Password-123!'],
    [],
    ['REMOTE_ADDR' => '127.0.0.1']
));
if ($response->status() !== 200 || !str_contains($response->content(), '"role":"super_administrator"')) {
    $errors[] = '超级管理员凭据没有获得 Vue 后台登录权限。';
}

$response = $app->router()->dispatch(new Request('GET', $adminDashboard));
if ($response->status() !== 200 || !str_contains($response->content(), '"dashboard"')) {
    $errors[] = '超级管理员没有获得 Vue 后台 Dashboard 权限。';
}
// ==================== 结束：真实 Vue 后台路由认证 ====================

// ==================== 开始：临时文件清理 ====================
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($temp, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
);
foreach ($iterator as $item) {
    $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
}
@rmdir($temp);
// ==================== 结束：临时文件清理 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "后台认证与 Dashboard 检查通过。\n");
