<?php
declare(strict_types=1);

/**
 * AqTide Installer 公共辅助函数。
 *
 * Installer 只依赖最少的 PHP 能力，并直接读取 source/i18n，
 * 即使正常 Application 尚未配置也可以工作。
 */

/**
 * 返回当前 AqTide 产品版本。
 */
function aq_install_version(string $root): string
{
    // ==================== 开始：版本读取 ====================
    $path = $root . '/config/config_global.php';
    if (!is_file($path)) {
        return '0.1.85';
    }

    $config = require $path;

    return is_array($config)
        ? (string) ($config['app']['version'] ?? '0.1.85')
        : '0.1.85';
    // ==================== 结束：版本读取 ====================
}

/**
 * 返回 Installer 的固定 Web 命名空间。
 *
 * AqTide 正式站点入口永远是 /，安装器永远只工作在 /install/。
 */
function aq_install_web_base(): string
{
    return '/install/';
}

/**
 * 返回安装完成页使用的后台入口。
 *
 * Installer 不启动完整 Application，因此这里只读取产品默认配置和已存在的站点配置，
 * 并复用后台入口相同的单段路径约束，避免完成页继续生成历史 /admin 地址。
 */
function aq_install_admin_url(?string $root = null): string
{
    $root = $root !== null ? rtrim($root, '/\\') : dirname(__DIR__, 2);
    $entry = 'aq-admin';

    foreach ([$root . '/config/config_global.php', $root . '/aq-config.php'] as $path) {
        if (!is_file($path)) {
            continue;
        }

        $config = require $path;
        $candidate = is_array($config) ? ($config['admin']['entry'] ?? null) : null;
        if (is_string($candidate) && $candidate !== '') {
            $entry = $candidate;
        }
    }

    $entry = trim($entry, '/');
    if (preg_match('/^[a-z][a-z0-9-]{1,63}$/', $entry) !== 1) {
        $entry = 'aq-admin';
    }

    return '/' . $entry;
}

/**
 * 构造 Installer 规范 URL，禁止步骤链接退回站点根目录。
 *
 * @param array<string, scalar|null> $extra
 */
function aq_install_url(int $step = 1, string $locale = 'zh-CN', array $extra = []): string
{
    // ==================== 开始：Installer 规范 URL ====================
    $query = [];

    if ($step > 1) {
        $query['step'] = max(1, min(7, $step));
    }

    if ($locale !== 'zh-CN') {
        $query['locale'] = $locale;
    } elseif ($step > 1 || $extra !== []) {
        $query['locale'] = 'zh-CN';
    }

    foreach ($extra as $key => $value) {
        if ($value !== null && $value !== '') {
            $query[$key] = $value;
        }
    }

    return aq_install_web_base() . ($query === []
        ? ''
        : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    // ==================== 结束：Installer 规范 URL ====================
}

/**
 * 返回最终配置提交入口。
 *
 * 最终安装写操作只允许 POST 到独立 setup-config.php，
 * 该入口会再次检查 aq-config.php 与 install.lock。
 */
function aq_install_setup_config_url(string $locale = 'zh-CN'): string
{
    $query = $locale === 'zh-CN' ? '' : '?locale=' . rawurlencode($locale);

    return '/install/setup' . $query;
}



/**
 * 返回当前 Installer 正式安装事务令牌。
 *
 * 事务令牌只存在于当前 Installer Session，用于把“正式安装 POST”和
 * “独立进度轮询 GET”绑定在同一个浏览器会话中。它不承担安装授权，
 * 正式写入仍需 CSRF、许可、环境检测、复核确认和安装锁全部通过。
 */
function aq_install_transaction_token(): string
{
    aq_install_session_start();

    if (!isset($_SESSION['_aq_install_transaction_token'])
        || !is_string($_SESSION['_aq_install_transaction_token'])
        || strlen($_SESSION['_aq_install_transaction_token']) !== 48
    ) {
        $_SESSION['_aq_install_transaction_token'] = bin2hex(random_bytes(24));
    }

    return (string) $_SESSION['_aq_install_transaction_token'];
}

/**
 * 校验当前 Session 的正式安装事务令牌。
 */
function aq_install_verify_transaction_token(?string $token): bool
{
    return is_string($token)
        && strlen($token) === 48
        && ctype_xdigit($token)
        && hash_equals(aq_install_transaction_token(), strtolower($token));
}

/**
 * 返回私有安装进度目录。
 */
function aq_install_progress_directory(string $root): string
{
    return $root . '/storage/temp/installer-progress';
}

/**
 * 返回事务令牌对应的私有进度文件。
 */
function aq_install_progress_path(string $root, string $token): string
{
    if (strlen($token) !== 48 || !ctype_xdigit($token)) {
        throw new RuntimeException('Installer 安装事务令牌无效。');
    }

    return aq_install_progress_directory($root) . '/' . hash('sha256', strtolower($token)) . '.json';
}

/**
 * 原子写入服务器端真实安装进度。
 *
 * 进度文件位于 storage/temp，不在 Web Root；浏览器只能通过 progress.php
 * 在 Session + 随机事务令牌双重校验后读取，避免暴露安装内部状态。
 *
 * @param array<string, mixed> $payload
 */
function aq_install_progress_write(string $root, string $token, array $payload): void
{
    $directory = aq_install_progress_directory($root);
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('无法创建 Installer 私有进度目录，请检查 storage/temp 权限。');
    }

    $target = aq_install_progress_path($root, $token);
    $payload['updated_at'] = time();
    $json = json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    $temp = $directory . '/.' . basename($target) . '.' . bin2hex(random_bytes(6)) . '.tmp';

    if (file_put_contents($temp, $json . "\n", LOCK_EX) === false) {
        throw new RuntimeException('无法写入 Installer 进度文件，请检查 storage/temp 权限。');
    }
    @chmod($temp, 0600);

    if (!@rename($temp, $target)) {
        @unlink($temp);
        throw new RuntimeException('无法原子更新 Installer 进度文件。');
    }
    @chmod($target, 0600);
}

/**
 * 尽力写入安装进度。
 *
 * 正式数据库写入开始后，遥测失败不能反过来制造“半安装”；因此后续进度
 * 更新采用失败关闭到 UI、但不中断核心事务的策略。最终 POST 仍会返回结果。
 *
 * @param array<string, mixed> $payload
 */
function aq_install_progress_write_safe(string $root, string $token, array $payload): void
{
    try {
        aq_install_progress_write($root, $token, $payload);
    } catch (Throwable) {
        // 进度遥测不是数据库一致性边界，禁止因 UI 状态文件失败中断已开始的安装事务。
    }
}

/**
 * 读取当前真实安装进度。
 *
 * @return array<string, mixed>|null
 */
function aq_install_progress_read(string $root, string $token): ?array
{
    $path = aq_install_progress_path($root, $token);
    if (!is_file($path) || is_link($path)) {
        return null;
    }

    $json = file_get_contents($path);
    if (!is_string($json) || $json === '') {
        return null;
    }

    $data = json_decode($json, true);
    return is_array($data) ? $data : null;
}

/**
 * 删除过期 Installer 进度文件，避免 storage/temp 长期积累。
 */
function aq_install_progress_prune(string $root, int $ttl = 3600): void
{
    $directory = aq_install_progress_directory($root);
    if (!is_dir($directory)) {
        return;
    }

    $cutoff = time() - max(600, $ttl);
    foreach (glob($directory . '/*.json') ?: [] as $file) {
        if (is_file($file) && !is_link($file) && (int) @filemtime($file) < $cutoff) {
            @unlink($file);
        }
    }
}

/**
 * 输出 Installer 专用安全响应头。
 *
 * Installer 不依赖第三方脚本、字体或远程资源，因此可以使用严格 CSP。
 */
function aq_install_security_headers(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow', true);
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), browsing-topics=()');
    header(
        "Content-Security-Policy: default-src 'none'; "
        . "script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; "
        . "connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'; object-src 'none'"
    );
}

/**
 * 限制 Installer 请求体大小。
 * Installer 没有文件上传，正常请求远小于该阈值。
 */
function aq_install_enforce_request_size(int $maxBytes = 262144): void
{
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length > $maxBytes) {
        http_response_code(413);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Installer 请求体过大，已拒绝处理。';
        exit;
    }
}

/**
 * 对浏览器提供的 Fetch Metadata / Origin 做同源防护。
 * CSRF Token 仍是主校验；此处作为第二层跨站请求阻断。
 */
function aq_install_assert_same_origin_request(): void
{
    $fetchSite = strtolower(trim((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
    if ($fetchSite === 'cross-site') {
        throw new RuntimeException('Installer 拒绝跨站提交。');
    }

    $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin === '') {
        return;
    }

    $originHost = strtolower((string) (parse_url($origin, PHP_URL_HOST) ?: ''));
    $requestHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $requestHost = preg_replace('/:\\d+$/', '', $requestHost) ?: $requestHost;

    if ($originHost === '' || $requestHost === '' || !hash_equals($requestHost, $originHost)) {
        throw new RuntimeException('Installer Origin 校验失败。');
    }
}

/**
 * Session 级轻量节流，防止误操作或脚本高频触发数据库探测等高成本动作。
 */
function aq_install_rate_limit(string $bucket, int $limit, int $windowSeconds): void
{
    aq_install_session_start();
    $now = time();
    $key = '_aq_install_rate_' . preg_replace('/[^a-z0-9_]/i', '_', $bucket);
    $history = isset($_SESSION[$key]) && is_array($_SESSION[$key]) ? $_SESSION[$key] : [];
    $history = array_values(array_filter(
        array_map('intval', $history),
        static fn (int $timestamp): bool => $timestamp > $now - $windowSeconds
    ));

    if (count($history) >= $limit) {
        throw new RuntimeException('操作过于频繁，请稍后再试。');
    }

    $history[] = $now;
    $_SESSION[$key] = $history;
}

/**
 * 建立 Installer Session。
 */
function aq_install_session_start(): void
{
    // ==================== 开始：Installer Session ====================
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Strict');
        session_name('AQTIDE_INSTALL');
        session_set_cookie_params([
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Strict',
            'path' => '/install/',
        ]);
        session_start();

        if (!isset($_SESSION['_aq_install_session_bound'])) {
            session_regenerate_id(true);
            $_SESSION['_aq_install_session_bound'] = true;
        }
    }
    // ==================== 结束：Installer Session ====================
}

/**
 * 返回 Installer CSRF Token。
 */
function aq_install_csrf_token(): string
{
    // ==================== 开始：安装 CSRF ====================
    aq_install_session_start();

    if (!isset($_SESSION['_aq_install_csrf'])) {
        $_SESSION['_aq_install_csrf'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['_aq_install_csrf'];
    // ==================== 结束：安装 CSRF ====================
}

/**
 * 校验 Installer CSRF。
 */
function aq_install_verify_csrf(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && hash_equals(aq_install_csrf_token(), $token);
}

/**
 * HTML 安全输出。
 */
function aq_install_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * 保存安装表单的非敏感字段，避免验证失败后全部重填。
 *
 * @param array<string, mixed> $data
 */
function aq_install_remember(array $data): void
{
    // ==================== 开始：安装表单暂存 ====================
    aq_install_session_start();

    $allowed = [
        'db_driver',
        'db_host',
        'db_port',
        'db_name',
        'db_user',
        'db_prefix',
        'redis_enabled',
        'redis_host',
        'redis_port',
        'redis_database',
        'redis_prefix',
        'site_name',
        'site_url',
        'admin_user',
        'admin_email',
    ];

    foreach ($allowed as $field) {
        if (array_key_exists($field, $data)) {
            $_SESSION['_aq_install_form'][$field] = trim((string) $data[$field]);
        }
    }

    // Checkbox 的缺省语义由具体步骤处理；通用暂存不能因为站点表单没有 Redis 字段而清空数据库步骤状态。
    // ==================== 结束：安装表单暂存 ====================
}

/**
 * 读取上一次填写值。
 */
function aq_install_old(string $key, string $default = ''): string
{
    aq_install_session_start();

    return isset($_SESSION['_aq_install_form'][$key])
        ? (string) $_SESSION['_aq_install_form'][$key]
        : $default;
}

/**
 * 将数据库配置暂存在 Installer Session。
 *
 * 密码仅保存在服务端 Session，不写入 URL、HTML hidden input 或浏览器 History。
 *
 * @param array<string, mixed> $data
 */
function aq_install_remember_database(array $data): void
{
    aq_install_remember($data);
    aq_install_session_start();

    // 数据库表单中的 Redis Checkbox 未提交才代表主动关闭，不能把这个规则放进通用 aq_install_remember()。
    $_SESSION['_aq_install_form']['redis_enabled'] = array_key_exists('redis_enabled', $data) ? '1' : '';
    $_SESSION['_aq_install_secret']['db_password'] = (string) ($data['db_password'] ?? '');
    $_SESSION['_aq_install_secret']['redis_password'] = (string) ($data['redis_password'] ?? '');
    $_SESSION['_aq_install_database_ready'] = true;
    unset(
        $_SESSION['_aq_install_site_ready'],
        $_SESSION['_aq_install_review_confirmed'],
        $_SESSION['_aq_install_transaction_token']
    );
}

/**
 * 保存数据库选择页已经进入配置态的草稿，不把密码写入浏览器或草稿字段。
 *
 * @param array<string, mixed> $data
 */
function aq_install_remember_database_draft(array $data): void
{
    aq_install_remember($data);
    aq_install_session_start();

    $_SESSION['_aq_install_form']['redis_enabled'] = array_key_exists('redis_enabled', $data) ? '1' : '';
    unset(
        $_SESSION['_aq_install_review_confirmed'],
        $_SESSION['_aq_install_transaction_token']
    );
}

/** 清除数据库选择/填写草稿，让用户明确通过按钮重新选择数据库。 */
function aq_install_clear_database_draft(): void
{
    aq_install_session_start();

    foreach ([
        'db_driver',
        'db_host',
        'db_port',
        'db_name',
        'db_user',
        'db_prefix',
        'redis_enabled',
        'redis_host',
        'redis_port',
        'redis_database',
        'redis_prefix',
    ] as $field) {
        unset($_SESSION['_aq_install_form'][$field]);
    }

    unset(
        $_SESSION['_aq_install_secret']['db_password'],
        $_SESSION['_aq_install_secret']['redis_password'],
        $_SESSION['_aq_install_database_ready'],
        $_SESSION['_aq_install_review_confirmed'],
        $_SESSION['_aq_install_transaction_token']
    );
    aq_install_set_database_mode('fresh');
}

/**
 * 返回 Session 中完整数据库配置源数据。
 *
 * @return array<string, string>
 */
function aq_install_database_session_source(): array
{
    aq_install_session_start();
    $form = isset($_SESSION['_aq_install_form']) && is_array($_SESSION['_aq_install_form'])
        ? $_SESSION['_aq_install_form']
        : [];
    $secret = isset($_SESSION['_aq_install_secret']) && is_array($_SESSION['_aq_install_secret'])
        ? $_SESSION['_aq_install_secret']
        : [];

    return array_merge($form, [
        'db_password' => (string) ($secret['db_password'] ?? ''),
        'redis_password' => (string) ($secret['redis_password'] ?? ''),
    ]);
}

function aq_install_database_ready(): bool
{
    aq_install_session_start();
    return ($_SESSION['_aq_install_database_ready'] ?? false) === true;
}


/**
 * 保存当前数据库处理模式。
 *
 * fresh：全新安装，只允许空前缀；
 * recover：保留既有 AqTide 数据，执行缺失 Migration 并重建本地配置/安装锁；
 * reinstall：确认后清空已识别的 AqTide 同前缀数据，再执行全新安装。
 *
 * @param array<string, mixed>|null $installation
 */
function aq_install_set_database_mode(string $mode, ?array $installation = null): void
{
    aq_install_session_start();
    if (!in_array($mode, ['fresh', 'recover', 'reinstall'], true)) {
        throw new InvalidArgumentException('Installer 数据库处理模式无效。');
    }

    $_SESSION['_aq_install_database_mode'] = $mode;
    if ($installation !== null) {
        $_SESSION['_aq_install_existing'] = [
            'detected' => ($installation['detected'] ?? false) === true,
            'version' => (string) ($installation['version'] ?? ''),
            'installation_id' => (string) ($installation['installation_id'] ?? ''),
            'site_name' => (string) ($installation['site_name'] ?? ''),
            'site_url' => (string) ($installation['site_url'] ?? ''),
            'locale' => (string) ($installation['locale'] ?? ''),
            'table_count' => (int) ($installation['table_count'] ?? 0),
        ];
    } else {
        unset($_SESSION['_aq_install_existing']);
    }

    unset($_SESSION['_aq_install_review_confirmed'], $_SESSION['_aq_install_transaction_token']);
}

/** 返回当前数据库处理模式。 */
function aq_install_database_mode(): string
{
    aq_install_session_start();
    $mode = (string) ($_SESSION['_aq_install_database_mode'] ?? 'fresh');

    return in_array($mode, ['fresh', 'recover', 'reinstall'], true) ? $mode : 'fresh';
}

/** @return array<string, mixed> */
function aq_install_existing_installation(): array
{
    aq_install_session_start();
    $installation = $_SESSION['_aq_install_existing'] ?? [];
    return is_array($installation) ? $installation : [];
}

/**
 * 恢复/升级模式没有新的管理员表单；数据库步骤确认后即可进入复核页。
 */
function aq_install_mark_existing_site_ready(): void
{
    aq_install_session_start();
    $_SESSION['_aq_install_site_ready'] = true;
    unset($_SESSION['_aq_install_review_confirmed'], $_SESSION['_aq_install_transaction_token']);
}

/**
 * 暂存站点与管理员配置；管理员密码只进入服务端 Session。
 *
 * @param array<string, mixed> $data
 */
function aq_install_remember_site(array $data): void
{
    aq_install_remember($data);
    aq_install_session_start();
    $_SESSION['_aq_install_secret']['admin_password'] = (string) ($data['admin_password'] ?? '');
    $_SESSION['_aq_install_site_ready'] = true;
    unset($_SESSION['_aq_install_review_confirmed'], $_SESSION['_aq_install_transaction_token']);
}

/** @return array<string, string> */
function aq_install_site_session_source(): array
{
    aq_install_session_start();
    $form = isset($_SESSION['_aq_install_form']) && is_array($_SESSION['_aq_install_form'])
        ? $_SESSION['_aq_install_form']
        : [];
    $secret = isset($_SESSION['_aq_install_secret']) && is_array($_SESSION['_aq_install_secret'])
        ? $_SESSION['_aq_install_secret']
        : [];

    return array_merge($form, [
        'admin_password' => (string) ($secret['admin_password'] ?? ''),
    ]);
}

function aq_install_site_ready(): bool
{
    aq_install_session_start();
    return ($_SESSION['_aq_install_site_ready'] ?? false) === true;
}

function aq_install_mark_review_confirmed(): void
{
    aq_install_session_start();
    $_SESSION['_aq_install_review_confirmed'] = true;
    // 每次重新确认都生成新的正式安装事务令牌，避免复用旧事务状态。
    unset($_SESSION['_aq_install_transaction_token']);
}

function aq_install_review_confirmed(): bool
{
    aq_install_session_start();
    return ($_SESSION['_aq_install_review_confirmed'] ?? false) === true;
}

/**
 * 安装成功后立即擦除数据库/管理员密码等敏感 Session 内容，
 * 只保留一次性清理 install/ 所需的最小完成态与 CSRF。
 */
function aq_install_mark_completed(string $installationId, string $transactionToken = ''): void
{
    aq_install_session_start();

    $csrf = (string) ($_SESSION['_aq_install_csrf'] ?? '');
    $_SESSION = [
        '_aq_install_session_bound' => true,
        '_aq_install_csrf' => $csrf,
        '_aq_install_completed' => $installationId,
        '_aq_install_completed_at' => time(),
        // 安装完成后短时间保留当前事务令牌，让 progress.php 能读到 100% 完成态。
        '_aq_install_transaction_token' => $transactionToken,
    ];
}

function aq_install_completed_id(): string
{
    aq_install_session_start();
    $time = (int) ($_SESSION['_aq_install_completed_at'] ?? 0);
    // 安装完成后给用户留出足够的验证时间；仍受同一 Session、CSRF 和 install.lock 身份校验保护。
    if ($time < time() - 86400) {
        return '';
    }
    return (string) ($_SESSION['_aq_install_completed'] ?? '');
}

/**
 * 完成安装后清理 Installer Session 中的敏感与临时状态。
 */
function aq_install_session_finish(): void
{
    // ==================== 开始：安装 Session 清理 ====================
    aq_install_session_start();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => (string) ($params['path'] ?? '/install/'),
            'domain' => (string) ($params['domain'] ?? ''),
            'secure' => (bool) ($params['secure'] ?? false),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    session_destroy();
    // ==================== 结束：安装 Session 清理 ====================
}

/**
 * 自动推断当前站点 URL。
 */
function aq_install_detect_site_url(): string
{
    // ==================== 开始：站点 URL 推断 ====================
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));

    if ($host === '' || preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host) !== 1) {
        $host = 'localhost';
    }

    return $scheme . '://' . $host;
    // ==================== 结束：站点 URL 推断 ====================
}

/**
 * 开始记录许可阅读时间。
 *
 * 倒计时只负责改善阅读体验，不替代最终的“同意并继续”明确确认。
 */
function aq_install_license_begin(): void
{
    // ==================== 开始：许可阅读计时 ====================
    aq_install_session_start();

    if (!isset($_SESSION['_aq_install_license_started_at'])) {
        $_SESSION['_aq_install_license_started_at'] = time();
    }
    // ==================== 结束：许可阅读计时 ====================
}

/**
 * 返回许可页已经停留的秒数。
 */
function aq_install_license_elapsed(): int
{
    aq_install_session_start();
    $startedAt = (int) ($_SESSION['_aq_install_license_started_at'] ?? time());

    return max(0, time() - $startedAt);
}

/**
 * 标记许可正文已经滚动阅读到末尾。
 */
function aq_install_mark_license_read(): void
{
    // ==================== 开始：许可阅读完成标记 ====================
    aq_install_session_start();
    $_SESSION['_aq_install_license_read'] = true;
    // ==================== 结束：许可阅读完成标记 ====================
}

/**
 * 判断许可确认按钮是否可以开放。
 *
 * 用户满足任一条件即可继续：正文滚动到底，或许可页面停留满 10 秒。
 */
function aq_install_license_ready(): bool
{
    aq_install_session_start();

    return ($_SESSION['_aq_install_license_read'] ?? false) === true
        || aq_install_license_elapsed() >= 10;
}

/**
 * 标记用户已经明确接受安装许可说明。
 *
 * 许可接受必须同时满足：
 * 1. 已完成阅读门槛；
 * 2. 明确提交“我已同意并遵守协议”确认值。
 *
 * 前端 Checkbox 只负责交互反馈，真正是否允许进入下一阶段由这里再次验证。
 */
function aq_install_accept_license(
    mixed $confirmation,
    string $readingError,
    string $confirmationError
): void {
    // ==================== 开始：许可显式确认硬校验 ====================
    if (!aq_install_license_ready()) {
        throw new RuntimeException($readingError);
    }

    if (!is_string($confirmation) || !hash_equals('1', $confirmation)) {
        throw new RuntimeException($confirmationError);
    }

    aq_install_session_start();
    $_SESSION['_aq_install_license'] = true;
    // ==================== 结束：许可显式确认硬校验 ====================
}

/**
 * 用户拒绝许可时清空许可状态并回到欢迎页。
 */
function aq_install_reject_license(): void
{
    // ==================== 开始：许可拒绝状态清理 ====================
    aq_install_session_start();
    unset(
        $_SESSION['_aq_install_license'],
        $_SESSION['_aq_install_license_started_at'],
        $_SESSION['_aq_install_license_read']
    );
    // ==================== 结束：许可拒绝状态清理 ====================
}

/**
 * 判断是否已经接受许可说明。
 */
function aq_install_license_accepted(): bool
{
    aq_install_session_start();

    return ($_SESSION['_aq_install_license'] ?? false) === true;
}

/**
 * 返回安装步骤定义。
 *
 * @return array<int, array{title:string,description:string}>
 */
function aq_install_steps(array $clang): array
{
    return [
        1 => [
            'title' => $clang['steps_welcome_title'],
            'description' => $clang['steps_welcome_description'],
        ],
        2 => [
            'title' => $clang['steps_license_title'],
            'description' => $clang['steps_license_description'],
        ],
        3 => [
            'title' => $clang['steps_check_title'],
            'description' => $clang['steps_check_description'],
        ],
        4 => [
            'title' => $clang['steps_database_title'],
            'description' => $clang['steps_database_description'],
        ],
        5 => [
            'title' => $clang['steps_site_title'],
            'description' => $clang['steps_site_description'],
        ],
        6 => [
            'title' => $clang['steps_review_title'],
            'description' => $clang['steps_review_description'],
        ],
        7 => [
            'title' => $clang['steps_install_title'],
            'description' => $clang['steps_install_description'],
        ],
    ];
}

/**
 * 输出 JSON 并立即结束 Installer 请求。
 *
 * @param array<string, mixed> $payload
 */
function aq_install_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    exit;
}
