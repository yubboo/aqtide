<?php
declare(strict_types=1);

/**
 * AqTide Installer 环境、扩展、文件与权限真实检测。
 */

/**
 * 返回安装环境检测结果。
 *
 * @return array<string, array{title:string,description:string,rows:list<array<string,mixed>>}>
 */
function aq_install_checks(string $root): array
{
    // ==================== 开始：运行环境检测 ====================
    $memoryBytes = aq_install_ini_bytes((string) ini_get('memory_limit'));
    $executionTime = (int) ini_get('max_execution_time');
    $runtimeRows = [
        aq_install_check_row(
            'PHP 版本',
            true,
            version_compare(PHP_VERSION, '8.2.0', '>='),
            PHP_VERSION,
            '>= 8.2.0'
        ),
        aq_install_check_row(
            'PHP 架构',
            true,
            PHP_INT_SIZE >= 8,
            PHP_INT_SIZE >= 8 ? '64-bit' : '32-bit',
            '64-bit'
        ),
        aq_install_check_row(
            'PHP SAPI',
            true,
            PHP_SAPI !== '',
            PHP_SAPI,
            '可用 Web SAPI'
        ),
        aq_install_check_row(
            '内存限制',
            true,
            $memoryBytes === -1 || $memoryBytes >= 128 * 1024 * 1024,
            (string) ini_get('memory_limit'),
            '>= 128M'
        ),
        aq_install_check_row(
            '最大执行时间',
            false,
            $executionTime === 0 || $executionTime >= 30,
            $executionTime === 0 ? '无限制' : $executionTime . ' 秒',
            '建议 >= 30 秒'
        ),
        aq_install_check_row(
            '默认时区',
            false,
            date_default_timezone_get() !== '',
            date_default_timezone_get(),
            '已配置'
        ),
        aq_install_check_row(
            '操作系统',
            false,
            PHP_OS_FAMILY !== '',
            PHP_OS_FAMILY,
            '信息项'
        ),
    ];
    // ==================== 结束：运行环境检测 ====================

    // ==================== 开始：必需 PHP 扩展检测 ====================
    $requiredExtensions = [
        'PDO' => extension_loaded('pdo'),
        '数据库 PDO 驱动' => extension_loaded('pdo_mysql') || extension_loaded('pdo_pgsql'),
        'OpenSSL' => extension_loaded('openssl'),
        'Mbstring' => extension_loaded('mbstring'),
        'JSON' => extension_loaded('json'),
        'Fileinfo' => extension_loaded('fileinfo'),
        'Filter' => extension_loaded('filter'),
        'Hash' => extension_loaded('hash'),
        'Session' => extension_loaded('session'),
    ];

    $requiredExtensionRows = [];
    foreach ($requiredExtensions as $name => $enabled) {
        $requiredExtensionRows[] = aq_install_check_row(
            $name,
            true,
            $enabled,
            $enabled ? '已启用' : '未启用',
            '必须启用'
        );
    }
    // ==================== 结束：必需 PHP 扩展检测 ====================

    // ==================== 开始：可选能力检测 ====================
    $optionalExtensions = [
        'OPcache' => extension_loaded('Zend OPcache') || extension_loaded('opcache'),
        'PDO MySQL / MariaDB' => extension_loaded('pdo_mysql'),
        'PDO PostgreSQL' => extension_loaded('pdo_pgsql'),
        'Redis' => extension_loaded('redis'),
        'GD / Imagick' => extension_loaded('gd') || extension_loaded('imagick'),
        'Intl' => extension_loaded('intl'),
        'cURL' => extension_loaded('curl'),
    ];

    $optionalRows = [];
    foreach ($optionalExtensions as $name => $enabled) {
        $optionalRows[] = aq_install_check_row(
            $name,
            false,
            $enabled,
            $enabled ? '已启用' : '未启用',
            '推荐启用'
        );
    }
    // ==================== 结束：可选能力检测 ====================

    // ==================== 开始：系统层文件检测 ====================
    $systemFiles = [
        'app.php',
        'autoload.php',
        'aq-config-sample.php',
        'config/config_global.php',
        'config/config_cache.php',
        'config/config_security.php',
        'public/index.php',
        'install/index.php',
        'install/setup-config.php',
        'install/cleanup.php',
        'install/include/install.php',
        'install/include/state.php',
        'install/include/check.php',
        'install/include/database.php',
        'install/include/config.php',
        'install/progress.php',
        'install/static/install.css',
        'install/static/install.js',
        'install/static/install-boot.js',
        'public/static/css/theme/theme.css',
        'public/static/js/theme/theme-boot.js',
        'public/static/js/theme/theme-mode.js',
        'install/template/page.php',
    ];
    $systemFileRows = aq_install_file_rows($root, $systemFiles, true);
    // ==================== 结束：系统层文件检测 ====================

    // ==================== 开始：核心程序文件检测 ====================
    $coreFiles = [
        'source/core/Application.php',
        'source/core/Autoloader.php',
        'source/core/Config.php',
        'source/core/Container.php',
        'source/core/Event.php',
        'source/core/I18n.php',
        'source/core/database/Database.php',
        'source/core/database/Migration.php',
        'source/core/http/Request.php',
        'source/core/http/Response.php',
        'source/core/routing/Router.php',
        'source/core/security/Security.php',
        'source/core/security/Csrf.php',
        'source/core/template/Template.php',
        'source/core/template/Compiler.php',
        'source/core/template/Runtime.php',
        'source/i18n/zh-CN/install/lang_install.php',
        'source/i18n/zh-CN/install/lang_check.php',
        'source/i18n/zh-CN/install/lang_database.php',
        'source/i18n/zh-TW/install/lang_install.php',
        'source/i18n/zh-TW/install/lang_check.php',
        'source/i18n/zh-TW/install/lang_database.php',
        'source/i18n/en-US/install/lang_install.php',
        'source/i18n/en-US/install/lang_check.php',
        'source/i18n/en-US/install/lang_database.php',
        'source/core/Asset.php',
        'source/core/Filesystem.php',
        'source/core/FunctionLoader.php',
        'source/core/Lifecycle.php',
        'source/core/Logger.php',
        'source/core/auth/Auth.php',
        'source/core/auth/Guard.php',
        'source/core/cache/Cache.php',
        'source/core/cache/FileCache.php',
        'source/core/cache/RedisCache.php',
        'source/core/data/Connector.php',
        'source/core/data/ConnectorRegistry.php',
        'source/core/data/Subscription.php',
        'source/core/database/Adapter.php',
        'source/core/database/Connection.php',
        'source/core/database/migrations/0.1.0.php',
        'source/core/database/migrations/0.1.12.php',
        'source/core/database/Query.php',
        'source/core/database/Schema.php',
        'source/core/database/Transfer.php',
        'source/core/extension/ExtensionManager.php',
        'source/core/extension/Module.php',
        'source/core/extension/ModuleManager.php',
        'source/core/extension/PackageInstaller.php',
        'source/core/extension/PluginManager.php',
        'source/core/extension/StoreClient.php',
        'source/core/extension/ThemeManager.php',
        'source/core/http/Kernel.php',
        'source/core/http/Middleware.php',
        'source/core/identity/Identity.php',
        'source/core/queue/Queue.php',
        'source/core/queue/Worker.php',
        'source/core/routing/Route.php',
        'source/core/routing/RouteCollection.php',
        'source/core/security/Encrypt.php',
        'source/core/security/RateLimiter.php',
        'source/core/security/Validator.php',
        'source/core/session/Session.php',
        'source/core/session/SessionManager.php',
        'source/core/template/Cache.php',
        'source/core/template/Dependency.php',
        'source/core/template/Loader.php',
        'source/core/template/SafeHtml.php',
        'source/core/unit/AreaManager.php',
        'source/core/unit/PresetManager.php',
        'source/core/unit/UnitRegistry.php',
        'source/core/update/Integrity.php',
        'source/core/update/Package.php',
        'source/core/update/Updater.php',
        'source/core/update/Version.php',
    ];
    $coreFileRows = aq_install_file_rows($root, $coreFiles, true);
    // ==================== 结束：核心程序文件检测 ====================

    // ==================== 开始：官方模块文件检测 ====================
    $moduleFiles = [
        'modules/user/Module.php',
        'modules/user/schema.php',
        'modules/blog/Module.php',
        'modules/blog/schema.php',
        'modules/forum/Module.php',
        'modules/forum/schema.php',
        'modules/ai/Module.php',
        'modules/ai/schema.php',
        'modules/media/Module.php',
        'modules/media/schema.php',
        'modules/notification/Module.php',
        'modules/notification/schema.php',
        'modules/search/Module.php',
        'modules/search/schema.php',
        'extensions/themes/default/manifest.json',
        'modules/user/routes.php',
        'modules/user/src/UserService.php',
        'modules/blog/routes.php',
        'modules/blog/src/BlogService.php',
        'modules/forum/routes.php',
        'modules/forum/src/ForumService.php',
        'modules/ai/routes.php',
        'modules/ai/src/AiService.php',
        'modules/media/routes.php',
        'modules/media/src/MediaService.php',
        'modules/notification/routes.php',
        'modules/notification/src/NotificationService.php',
        'modules/search/routes.php',
        'modules/search/src/SearchService.php',
    ];
    $moduleFileRows = aq_install_file_rows($root, $moduleFiles, true);
    // ==================== 结束：官方模块文件检测 ====================

    // ==================== 开始：目录权限检测 ====================
    $writable = [
        '根目录（生成 aq-config.php）' => $root,
        'storage/' => $root . '/storage',
        'storage/cache/' => $root . '/storage/cache',
        'storage/cache/template/' => $root . '/storage/cache/template',
        'storage/cache/config/' => $root . '/storage/cache/config',
        'storage/logs/' => $root . '/storage/logs',
        'storage/sessions/' => $root . '/storage/sessions',
        'storage/queue/' => $root . '/storage/queue',
        'storage/temp/' => $root . '/storage/temp',
        'storage/locks/' => $root . '/storage/locks',
        'storage/uploads/' => $root . '/storage/uploads',
        'storage/private/' => $root . '/storage/private',
    ];

    $permissionRows = [];
    foreach ($writable as $name => $path) {
        if (!is_dir($path)) {
            @mkdir($path, 0775, true);
        }

        $writableNow = is_dir($path) && is_writable($path);
        $permissionRows[] = aq_install_check_row(
            $name,
            true,
            $writableNow,
            $writableNow ? '可写' : '不可写',
            '必须可写'
        );
    }
    // ==================== 结束：目录权限检测 ====================

    // ==================== 开始：公共前端资源检测 ====================
    $frontendFiles = [
        'public/static/css/common.css',
        'public/static/css/admin.css',
        'public/static/css/blog.css',
        'public/static/css/forum.css',
        'public/static/css/ai.css',
        'public/static/css/editor.css',
        'public/static/js/common.js',
        'public/static/js/admin.js',
        'public/static/js/blog.js',
        'public/static/js/forum.js',
        'public/static/js/forum-post.js',
        'public/static/js/ai.js',
        'public/static/js/editor.js',
        'public/static/js/ajax.js',
        'public/static/js/upload.js',
    ];
    $frontendFileRows = aq_install_file_rows($root, $frontendFiles, true);
    // ==================== 结束：公共前端资源检测 ====================

    // ==================== 开始：安装安全边界检测 ====================
    $configExists = is_file($root . '/aq-config.php');
    $installLockExists = is_file($root . '/storage/private/install.lock');
    $publicInsideStorage = str_starts_with(
        (string) (realpath($root . '/storage') ?: $root . '/storage'),
        (string) (realpath($root . '/public') ?: $root . '/public') . DIRECTORY_SEPARATOR
    );

    $securityRows = [
        aq_install_check_row(
            '站点实例配置',
            true,
            !$configExists,
            $configExists ? 'aq-config.php 已存在' : '尚未生成',
            '首次安装必须不存在'
        ),
        aq_install_check_row(
            '独立安装锁',
            true,
            !$installLockExists,
            $installLockExists ? 'install.lock 已存在' : '尚未生成',
            '首次安装必须不存在'
        ),
        aq_install_check_row(
            'Public Web Root 边界',
            true,
            is_dir($root . '/public'),
            is_dir($root . '/public') ? 'public/ 存在' : 'public/ 缺失',
            'public/ 必须存在'
        ),
        aq_install_check_row(
            '私有存储边界',
            true,
            !$publicInsideStorage,
            $publicInsideStorage ? 'storage 位于 public 内' : 'storage 位于 public 外',
            '必须位于 Web Root 外'
        ),
        aq_install_check_row(
            '随机数能力',
            true,
            function_exists('random_bytes'),
            function_exists('random_bytes') ? '可用' : '不可用',
            'random_bytes 必须可用'
        ),
    ];
    // ==================== 结束：安装安全边界检测 ====================

    return [
        'runtime' => [
            'title' => '运行环境',
            'description' => 'PHP 版本、架构与基础运行参数。',
            'rows' => $runtimeRows,
        ],
        'required_extensions' => [
            'title' => '必需扩展',
            'description' => '缺少任意必需扩展都会阻止安装。',
            'rows' => $requiredExtensionRows,
        ],
        'optional_extensions' => [
            'title' => '可选能力',
            'description' => '不会阻止安装，但会影响缓存、图像和国际化等增强能力。',
            'rows' => $optionalRows,
        ],
        'system_files' => [
            'title' => '系统层文件',
            'description' => '启动、配置、Web 入口与 Installer 自身文件。',
            'rows' => $systemFileRows,
        ],
        'core_files' => [
            'title' => '核心程序',
            'description' => 'Application、Database、HTTP、Router、Security 与 AqTpl 等核心文件。',
            'rows' => $coreFileRows,
        ],
        'module_files' => [
            'title' => '官方模块',
            'description' => 'User、Blog、Forum、AI、Media、Notification 与 Search 基础文件。',
            'rows' => $moduleFileRows,
        ],
        'permissions' => [
            'title' => '写入权限',
            'description' => 'Installer 创建站点配置与运行目录所需权限。',
            'rows' => $permissionRows,
        ],
        'frontend_files' => [
            'title' => '前端资源',
            'description' => '站点公共 CSS、JavaScript 与交互资源。',
            'rows' => $frontendFileRows,
        ],
        'security' => [
            'title' => '安装安全',
            'description' => '确认站点未安装，并保持 public 与私有目录边界。',
            'rows' => $securityRows,
        ],
    ];
}

/**
 * 读取当前 Installer 会话中的环境检测结果；仅在首次进入或明确要求重新检测时执行 IO 检测。
 *
 * @return array<string, array{title:string,description:string,rows:list<array<string,mixed>>}>
 */
function aq_install_checks_cached(string $root, bool $force = false): array
{
    aq_install_session_start();

    $cache = $_SESSION['_aq_install_checks_cache'] ?? null;
    if (!$force
        && is_array($cache)
        && (string) ($cache['root'] ?? '') === $root
        && is_array($cache['checks'] ?? null)) {
        return $cache['checks'];
    }

    $checks = aq_install_checks($root);
    $_SESSION['_aq_install_checks_cache'] = [
        'root' => $root,
        'checks' => $checks,
        'checked_at' => microtime(true),
    ];

    return $checks;
}

/**
 * 生成标准检测行。
 *
 * @return array{name:string,required:bool,ok:bool,current:string,expected:string}
 */
function aq_install_check_row(
    string $name,
    bool $required,
    bool $ok,
    string $current,
    string $expected
): array {
    return [
        'name' => $name,
        'required' => $required,
        'ok' => $ok,
        'current' => $current,
        'expected' => $expected,
    ];
}

/**
 * 批量生成文件检测结果。
 *
 * @param list<string> $files
 * @return list<array{name:string,required:bool,ok:bool,current:string,expected:string}>
 */
function aq_install_file_rows(string $root, array $files, bool $required): array
{
    $rows = [];

    foreach ($files as $relative) {
        $path = $root . '/' . $relative;
        $exists = is_file($path) && is_readable($path) && (int) @filesize($path) > 0;
        $rows[] = aq_install_check_row(
            $relative,
            $required,
            $exists,
            $exists ? '存在且可读' : '缺失或不可读',
            '存在且可读'
        );
    }

    return $rows;
}

/**
 * 判断所有“必须项”是否通过。
 *
 * @param array<string, array{rows:list<array<string,mixed>>}> $groups
 */
function aq_install_checks_passed(array $groups): bool
{
    foreach ($groups as $group) {
        foreach ($group['rows'] ?? [] as $row) {
            if (($row['required'] ?? false) && !($row['ok'] ?? false)) {
                return false;
            }
        }
    }

    return true;
}

/**
 * 汇总 Installer 检测数量。
 *
 * @param array<string, array{rows:list<array<string,mixed>>}> $groups
 * @return array{required_total:int,required_passed:int,optional_total:int,optional_enabled:int,failed:int}
 */
function aq_install_check_summary(array $groups): array
{
    $summary = [
        'required_total' => 0,
        'required_passed' => 0,
        'optional_total' => 0,
        'optional_enabled' => 0,
        'failed' => 0,
    ];

    foreach ($groups as $group) {
        foreach ($group['rows'] ?? [] as $row) {
            $required = (bool) ($row['required'] ?? false);
            $ok = (bool) ($row['ok'] ?? false);

            if ($required) {
                $summary['required_total']++;
                $ok ? $summary['required_passed']++ : $summary['failed']++;
            } else {
                $summary['optional_total']++;
                $ok ? $summary['optional_enabled']++ : null;
            }
        }
    }

    return $summary;
}

/**
 * 将 PHP ini 容量字符串转换为字节。
 */
function aq_install_ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '' || $value === '-1') {
        return -1;
    }

    $number = (float) $value;
    $unit = strtolower(substr($value, -1));

    return match ($unit) {
        'g' => (int) ($number * 1024 * 1024 * 1024),
        'm' => (int) ($number * 1024 * 1024),
        'k' => (int) ($number * 1024),
        default => (int) $number,
    };
}
