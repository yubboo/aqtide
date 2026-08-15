<?php
declare(strict_types=1);

/**
 * AqTide 0.1.85 前后台认证与 Dashboard 回归测试。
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

        if (str_contains($this->sql, 'WHERE username = :username OR email = :email')) {
            $username = (string) ($parameters[':username'] ?? '');
            $email = (string) ($parameters[':email'] ?? '');
            foreach ($this->pdo->users as $user) {
                if ($user['username'] === $username || $user['email'] === $email) {
                    $this->row = $user;
                    break;
                }
            }
            return true;
        }

        if (str_starts_with($this->sql, 'INSERT INTO') && str_contains($this->sql, 'password_hash')) {
            $id = $this->pdo->users === [] ? 1 : (max(array_keys($this->pdo->users)) + 1);
            $this->pdo->users[$id] = [
                'id' => $id,
                'username' => (string) ($parameters[':username'] ?? ''),
                'email' => (string) ($parameters[':email'] ?? ''),
                'password_hash' => (string) ($parameters[':password_hash'] ?? ''),
                'role' => (string) ($parameters[':role'] ?? 'member'),
                'status' => (string) ($parameters[':status'] ?? 'active'),
                'created_at' => (string) ($parameters[':created_at'] ?? ''),
                'updated_at' => (string) ($parameters[':updated_at'] ?? ''),
            ];
            $this->affected = 1;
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
$pdo->users[3] = [
    'id' => 3,
    'username' => 'member',
    'email' => 'member@example.com',
    'password_hash' => password_hash('Member-Password-123!', PASSWORD_DEFAULT),
    'role' => 'member',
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
$adminLoginPage = $app->router()->url('admin.login');
$adminSecurityPage = $app->router()->url('admin.security');
$adminSecurityVerify = $app->router()->url('admin.security.verify');
$adminSecuritySession = $app->router()->url('admin.security.session');
$adminSession = $app->router()->url('admin.api.session');
$adminLogin = $app->router()->url('admin.api.login');
$adminLogout = $app->router()->url('admin.api.logout');
$adminDashboard = $app->router()->url('admin.api.dashboard');
$userHome = $app->router()->url('user.home');
$userLogin = $app->router()->url('user.login');
$userRegister = $app->router()->url('user.register');
$userLogout = $app->router()->url('user.logout');
$entryServer = ['REMOTE_ADDR' => '127.0.0.1'];

if ($adminHome !== '/aq-admin' || $adminSecurityPage !== '/aq-admin/security' || $adminSession !== '/aq-admin/api/session') {
    $errors[] = '后台默认入口或会话 API 没有使用唯一的 /aq-admin 前缀。';
}
if ($userLogin !== '/user/login' || $userRegister !== '/user/register') {
    $errors[] = '前台登录或注册入口没有使用独立的用户路径。';
}
try {
    $app->router()->url('admin.register');
    $errors[] = '后台意外暴露了管理员注册命名路由。';
} catch (RuntimeException) {
    // 预期行为：管理员没有注册路由。
}
if ($app->router()->dispatch(new Request('POST', '/aq-admin/register'))->status() !== 404) {
    $errors[] = '后台管理员注册地址没有保持 404。';
}

$response = $app->router()->dispatch(new Request('GET', '/'));
if ($response->status() !== 200 || !str_contains($response->content(), 'href="/user/login"') || str_contains($response->content(), 'href="/aq-admin/login"')) {
    $errors[] = '游客前台入口错误地指向了后台登录，或没有指向前台登录。';
}

$response = $app->router()->dispatch(new Request('GET', $userLogin));
if ($response->status() !== 200
    || !str_contains($response->content(), 'aq-auth-body')
    || !str_contains($response->content(), 'aq-auth')
    || !str_contains($response->content(), 'aq-auth-footer')
    || !str_contains($response->content(), '前台账户')
    || str_contains($response->content(), 'class="aq-header"')
    || str_contains($response->content(), 'class="aq-footer"')) {
    $errors[] = '前台登录页没有使用独立认证布局，或错误引入了公共头尾。';
}

$response = $app->router()->dispatch(new Request('GET', $userRegister));
if ($response->status() !== 200
    || !str_contains($response->content(), 'aq-auth-body')
    || !str_contains($response->content(), 'aq-auth-footer')
    || !str_contains($response->content(), '普通会员')
    || str_contains($response->content(), 'class="aq-header"')
    || str_contains($response->content(), 'class="aq-footer"')
    || str_contains($response->content(), '/aq-admin')) {
    $errors[] = '前台注册页没有使用独立认证布局、背景资源或会员角色边界，或错误引入了公共头尾。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $userRegister,
    [],
    [
        '_token' => $token,
        'username' => 'new-member',
        'email' => 'new-member@example.com',
        'password' => 'New-Member-123!',
        'password_confirmation' => 'New-Member-123!',
    ],
    [],
    $entryServer
));
if ($response->status() !== 303 || ($pdo->users[4]['role'] ?? null) !== 'member') {
    $errors[] = '前台注册没有创建普通 member，或注册结果没有重定向到用户中心。';
}

$beforeEmailValidationCount = count($pdo->users);
$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $userRegister,
    [],
    [
        '_token' => $token,
        'username' => 'short-mail',
        'email' => '11@qq.com',
        'password' => 'Short-Mail-123!',
        'password_confirmation' => 'Short-Mail-123!',
    ],
    [],
    $entryServer
));
if ($response->status() !== 200
    || !str_contains($response->content(), '合法有效的邮箱地址')
    || count($pdo->users) !== $beforeEmailValidationCount) {
    $errors[] = '前台注册错误接受 11@qq.com 等不合规短邮箱，或错误写入了用户。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $userRegister,
    [],
    [
        '_token' => $token,
        'username' => '鱼',
        'email' => 'single-cjk@example.com',
        'password' => 'Single-Cjk-123!',
        'password_confirmation' => 'Single-Cjk-123!',
    ],
    [],
    $entryServer
));
if ($response->status() !== 200 || !str_contains($response->content(), '长度需为 2-64')) {
    $errors[] = '前台注册没有拒绝少于 2 个字符的用户名，或错误提示没有同步。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $userRegister,
    [],
    [
        '_token' => $token,
        'username' => '鱼二',
        'email' => 'cjk-member@example.com',
        'password' => 'Cjk-Member-123!',
        'password_confirmation' => 'Cjk-Member-123!',
    ],
    [],
    $entryServer
));
if ($response->status() !== 303 || ($pdo->users[5]['username'] ?? null) !== '鱼二') {
    $errors[] = '前台注册没有允许 2 个中文字符的用户名。';
}

$response = $app->router()->dispatch(new Request('GET', $userHome));
if ($response->status() !== 200 || !str_contains($response->content(), '鱼二') || str_contains($response->content(), 'href="/aq-admin"')) {
    $errors[] = '中文用户名注册后没有按普通 member 角色显示，或错误显示了后台入口。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request('POST', $userLogout, [], ['_token' => $token], [], $entryServer));
if ($response->status() !== 303) {
    $errors[] = '前台用户退出没有回到前台登录入口。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $userLogin,
    [],
    ['_token' => $token, 'login' => 'member', 'password' => 'Member-Password-123!'],
    [],
    $entryServer
));
if ($response->status() !== 303) {
    $errors[] = '已有普通会员无法通过前台登录入口登录。';
}
$response = $app->router()->dispatch(new Request('GET', '/'));
if ($response->status() !== 200 || !str_contains($response->content(), 'member')) {
    $errors[] = '前台登录后的普通会员状态没有回填到公共主题上下文。';
}

$token = $app->csrf()->token();
$app->router()->dispatch(new Request('POST', $userLogout, [], ['_token' => $token], [], $entryServer));
if (!is_file($root . '/source/app/admin/AdminSecurity.php')
    || !is_file($root . '/source/app/admin/views/security.php')
    || !is_file($root . '/public/static/image/admin/security-entry.png')
    || !is_file($root . '/public/static/image/admin/security-entry-light.png')
    || !is_file($root . '/public/static/admin/entry.js')
    || !str_contains((string) file_get_contents($root . '/source/app/admin/views/security.php'), 'data-security-transition')
    || !str_contains((string) file_get_contents($root . '/admin/src/security-entry.js'), 'completeTransition')
    || str_contains((string) file_get_contents($root . '/admin/src/security-entry.js'), 'encodeURIComponent')
    || str_contains((string) file_get_contents($root . '/public/static/admin/entry.js'), 'encodeURIComponent')
    || !str_contains((string) file_get_contents($root . '/public/static/admin/admin.css'), '.aq-admin-security-stage')
    || !str_contains((string) file_get_contents($root . '/public/static/admin/admin.css'), '.aq-admin-security-image--dark')
    || !str_contains((string) file_get_contents($root . '/public/static/admin/admin.css'), ':root[data-theme=dark] .aq-admin-security-image--light')
    || !str_contains((string) file_get_contents($root . '/public/static/admin/admin.css'), '.aq-admin-security-body.is-restoring:after')
    || !str_contains((string) file_get_contents($root . '/public/static/admin/admin.css'), '.aq-admin-security-transition')
    || str_contains((string) file_get_contents($root . '/admin/src/App.vue'), 'setInterval(checkEntryTrust')
    || str_contains((string) file_get_contents($root . '/admin/src/App.vue'), 'window.location.replace(adminRuntime.entryPath)')) {
    $errors[] = '后台安全入口缺少服务端页面、图片资源或生产样式。';
}
$securityReflection = new ReflectionClass(AqTide\App\Admin\AdminSecurity::class);
if ($securityReflection->getConstant('TOKEN_TTL') !== 300) {
    $errors[] = '后台安全入口必须使用五分钟标签页信任期限。';
}

$response = $app->router()->dispatch(new Request('GET', $adminHome, [], [], [], $entryServer));
if ($response->status() !== 200
    || !str_contains($response->content(), 'data-admin-security-path="/aq-admin/security"')
    || str_contains($response->content(), 'aq-admin-security-body')) {
    $errors[] = '后台刷新仍然把独立安全验证页渲染进后台入口，存在闪屏风险。';
}

$response = $app->router()->dispatch(new Request('GET', $adminSecurityPage, [], [], [], $entryServer));
if ($response->status() !== 200
    || !str_contains($response->content(), 'aq-admin-security-body is-restoring')
    || !str_contains($response->content(), 'security-entry-light.png')
    || !str_contains($response->content(), 'security-entry.png')
    || !str_contains($response->content(), 'aq-admin-security-transition')
    || !str_contains($response->content(), 'aq-header')
    || str_contains($response->content(), 'aq-footer')
    || !str_contains($response->content(), 'theme-boot.js')
    || !str_contains($response->content(), 'theme-mode.js')) {
    $errors[] = '独立后台安全验证页没有正确切换日夜图片、复用公共头部或移除公共底部。';
}

$response = $app->router()->dispatch(new Request('GET', $adminSession, [], [], [], $entryServer));
if ($response->status() !== 403 || !str_contains($response->content(), 'security_required')) {
    $errors[] = '未通过安全入口时，后台 Session API 仍然可访问。';
}

$response = $app->router()->dispatch(new Request('GET', $adminLoginPage));
if ($response->status() !== 200
    || !str_contains($response->content(), 'data-admin-security-path="/aq-admin/security"')
    || str_contains($response->content(), 'aq-admin-security-body')) {
    $errors[] = '直接访问后台登录页没有保持稳定后台壳，或错误渲染了安全验证页。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminLogin,
    [],
    ['_token' => $token, 'login' => 'admin', 'password' => 'wrong-password'],
    [],
    $entryServer
));
if ($response->status() !== 403 || !str_contains($response->content(), 'security_required')) {
    $errors[] = '未通过安全入口时，后台登录 API 仍然可调用。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminSecurityVerify,
    [],
    ['_token' => $token],
    [],
    ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_ACCEPT' => 'application/json']
));
$entryPayload = json_decode($response->content(), true);
$entryToken = is_array($entryPayload) ? (string) ($entryPayload['token'] ?? '') : '';
$entryServer = [
    'REMOTE_ADDR' => '127.0.0.1',
    'HTTP_X_AQTIDE_ADMIN_ENTRY' => $entryToken,
];
$response = $app->router()->dispatch(new Request('GET', $adminSecuritySession, [], [], [], $entryServer));
if ($response->status() !== 200 || !str_contains($response->content(), '"verified":true')) {
    $errors[] = '有效的标签页凭证无法通过安全会话检查。';
}
if (strlen($entryToken) !== 64) {
    $errors[] = '瀹夊叏鍏ュ叆娌℃湁杩斿洖 256-bit 鏍囩椤电被鍑瘉。';
}
if ($response->status() !== 200 || !str_contains($response->content(), '"verified":true')) {
    $errors[] = '后台安全入口验证未能建立安全 Session。';
}

$response = $app->router()->dispatch(new Request('GET', $adminHome, [], [], [], $entryServer));

if (
    $response->status() !== 200
    || !str_contains($response->content(), 'data-admin-entry="/aq-admin"')
    || !str_contains($response->content(), 'data-admin-security-path="/aq-admin/security"')
    || !str_contains($response->content(), '/static/admin/admin.js')
) {
    $errors[] = 'Vue 后台壳没有按默认后台入口正确渲染。';
}

if (
    !is_file($root . '/source/app/admin/views/app.php')
    || is_file($root . '/extensions/themes/default/templates/admin/app.php')
) {
    $errors[] = 'Vue 后台壳没有保持在核心 Admin 目录，或仍然错误地落在主题目录。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminLogin,
    [],
    ['_token' => $token, 'login' => 'member', 'password' => 'Member-Password-123!'],
    [],
    $entryServer
));
if ($response->status() !== 422 || !str_contains($response->content(), '账号、密码或管理员权限不正确')) {
    $errors[] = '普通前台会员可以绕过管理员角色校验进入后台。';
}

$response = $app->router()->dispatch(new Request('GET', $adminSession, [], [], [], $entryServer));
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
    $entryServer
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
    $entryServer
));
if ($response->status() !== 200
    || !str_contains($response->content(), 'admin@example.com')
    || !str_contains($response->content(), '"users.create"')
    || str_contains($response->content(), '"administrators.manage"')) {
    $errors[] = '正确管理员凭据没有完成 Vue 后台登录。';
}

$entryDigest = hash('sha256', $entryToken);
$_SESSION['_aqtide_admin_security_entry']['tabs'][$entryDigest]['issued_at'] = time() - 301;
$response = $app->router()->dispatch(new Request('GET', $adminSecuritySession, [], [], [], $entryServer));
if ($response->status() !== 200 || !str_contains($response->content(), '"verified":true')) {
    $errors[] = '管理员在后台运行超过入口凭证期限后，安全状态没有静默续期。';
}

$response = $app->router()->dispatch(new Request('GET', $adminDashboard));
if ($response->status() !== 200 || !str_contains($response->content(), '"dashboard"')) {
    $errors[] = '管理员在后台操作时仍被错误要求重复安全验证。';
}

$response = $app->router()->dispatch(new Request('GET', $adminDashboard, [], [], [], $entryServer));
if ($response->status() !== 200 || !str_contains($response->content(), '"dashboard"') || !str_contains($response->content(), '"user_count":5')) {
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
    $entryServer
));
if ($response->status() !== 200 || !str_contains($response->content(), '"authenticated":false')) {
    $errors[] = 'Vue 后台安全退出没有正确清理会话。';
}

$response = $app->router()->dispatch(new Request('GET', '/'));
if ($response->status() !== 200 || str_contains($response->content(), 'aq-user-menu__name') || !str_contains($response->content(), 'href="/user/login"')) {
    $errors[] = '后台退出后，前台仍然显示统一用户登录状态。';
}

$response = $app->router()->dispatch(new Request('GET', $adminSession, [], [], [], $entryServer));
$newTabResponse = $app->router()->dispatch(new Request('GET', $adminSession, [], [], [], ['REMOTE_ADDR' => '127.0.0.1']));
if ($newTabResponse->status() !== 403 || !str_contains($newTabResponse->content(), 'security_required')) {
    $errors[] = '新标签页仍然必须经过安全入口验证。';
}
if ($response->status() !== 200 || !str_contains($response->content(), '"authenticated":false')) {
    $errors[] = '同一标签页退出后安全入口信任没有保留。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminSecurityVerify,
    [],
    ['_token' => $token],
    [],
    ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_ACCEPT' => 'application/json']
));
$entryPayload = json_decode($response->content(), true);
$entryToken = is_array($entryPayload) ? (string) ($entryPayload['token'] ?? '') : '';
$entryServer['HTTP_X_AQTIDE_ADMIN_ENTRY'] = $entryToken;
if ($response->status() !== 200 || !str_contains($response->content(), '"verified":true')) {
    $errors[] = '退出后重新进入后台未能通过安全入口。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request(
    'POST',
    $adminLogin,
    [],
    ['_token' => $token, 'login' => 'super-admin', 'password' => 'Super-Password-123!'],
    [],
    $entryServer
));
if ($response->status() !== 200
    || !str_contains($response->content(), '"role":"super_administrator"')
    || !str_contains($response->content(), '"administrators.manage"')) {
    $errors[] = '超级管理员凭据没有获得 Vue 后台登录权限。';
}

$response = $app->router()->dispatch(new Request('GET', $adminDashboard, [], [], [], $entryServer));
if ($response->status() !== 200 || !str_contains($response->content(), '"dashboard"')) {
    $errors[] = '超级管理员没有获得 Vue 后台 Dashboard 权限。';
}

$token = $app->csrf()->token();
$response = $app->router()->dispatch(new Request('POST', $userLogout, [], ['_token' => $token], [], $entryServer));
if ($response->status() !== 303) {
    $errors[] = '前台退出没有清理统一用户会话。';
}
$response = $app->router()->dispatch(new Request('GET', $adminSession, [], [], [], $entryServer));
if ($response->status() !== 200 || !str_contains($response->content(), '"authenticated":false')) {
    $errors[] = '前台退出后，后台仍然保留管理员会话。';
}
// ==================== 结束：真实后台路由认证 ====================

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
