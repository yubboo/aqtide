<?php
declare(strict_types=1);

/**
 * AqTide Installer 数据库真实连接、检测与初始化。
 *
 * 0.1.11 起通过 Core Adapter 支持 MySQL / MariaDB / PostgreSQL 作为主数据库，
 * Redis 作为可选缓存服务。数据库类型由 Installer 显式选择，
 * 服务器端仍会再次检查对应 PDO / Redis 扩展，不能依赖前端状态绕过。
 */

use AqTide\Core\Database\Adapter;
use AqTide\Core\Database\Migration;
use AqTide\Core\Database\Schema;
use AqTide\Core\Security\Validator;

/**
 * 从 Installer 请求整理数据库参数。
 *
 * @param array<string, mixed> $source
 * @return array{driver:string,host:string,port:int,database:string,username:string,password:string,prefix:string,redis:array{enabled:bool,host:string,port:int,database:int,password:string,prefix:string}}
 */
function aq_install_database_payload(array $source): array
{
    // ==================== 开始：数据库请求标准化 ====================
    $driver = strtolower(trim((string) ($source['db_driver'] ?? 'mysql')));
    if (!in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
        $driver = 'mysql';
    }

    $defaultPort = $driver === 'pgsql' ? 5432 : 3306;

    return [
        'driver' => $driver,
        'host' => trim((string) ($source['db_host'] ?? '127.0.0.1')),
        'port' => (int) ($source['db_port'] ?? $defaultPort),
        'database' => trim((string) ($source['db_name'] ?? '')),
        'username' => trim((string) ($source['db_user'] ?? '')),
        'password' => (string) ($source['db_password'] ?? ''),
        'prefix' => trim((string) ($source['db_prefix'] ?? 'aq_')),
        'redis' => [
            'enabled' => (string) ($source['redis_enabled'] ?? '') === '1',
            'host' => trim((string) ($source['redis_host'] ?? '127.0.0.1')),
            'port' => (int) ($source['redis_port'] ?? 6379),
            'database' => (int) ($source['redis_database'] ?? 0),
            'password' => (string) ($source['redis_password'] ?? ''),
            'prefix' => trim((string) ($source['redis_prefix'] ?? 'aqtide:')),
        ],
    ];
    // ==================== 结束：数据库请求标准化 ====================
}

/**
 * 返回 Installer 当前服务器对数据库驱动的支持状态。
 *
 * @return array{mysql:bool,mariadb:bool,pgsql:bool,redis:bool}
 */
function aq_install_database_support(): array
{
    return [
        'mysql' => extension_loaded('pdo_mysql'),
        'mariadb' => extension_loaded('pdo_mysql'),
        'pgsql' => extension_loaded('pdo_pgsql'),
        'redis' => extension_loaded('redis') && class_exists('Redis'),
    ];
}

/**
 * 判断数据库主机是否为合法的主机名或 IP 地址。
 */
function aq_install_database_host_is_valid(string $host): bool
{
    $host = trim($host);
    if ($host === '' || strlen($host) > 255) {
        return false;
    }

    $isBracketed = str_starts_with($host, '[') && str_ends_with($host, ']');
    $address = $isBracketed ? substr($host, 1, -1) : $host;
    if ($isBracketed) {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
    }

    if (filter_var($address, FILTER_VALIDATE_IP) !== false) {
        return true;
    }

    $hostname = rtrim($address, '.');
    if ($hostname === '' || strlen($hostname) > 253) {
        return false;
    }

    // 纯数字点分形式只能是 IPv4，避免把 127.0.0.1.22 当作主机名。
    if (preg_match('/^\d+(?:\.\d+)+$/', $hostname) === 1) {
        return false;
    }

    foreach (explode('.', $hostname) as $label) {
        if (strlen($label) > 63
            || preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?$/', $label) !== 1
        ) {
            return false;
        }
    }

    return true;
}

/**
 * 校验主数据库连接参数与运行扩展。
 *
 * @param array<string, mixed> $database
 */
function aq_install_database_validate(array $database): void
{
    // ==================== 开始：数据库参数校验 ====================
    $driver = (string) ($database['driver'] ?? 'mysql');
    if (!in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
        throw new RuntimeException('不支持的数据库类型。');
    }

    $requiredExtension = $driver === 'pgsql' ? 'pdo_pgsql' : 'pdo_mysql';
    if (!extension_loaded($requiredExtension)) {
        throw new RuntimeException(
            $driver === 'pgsql'
                ? '当前 PHP 未安装 PDO PostgreSQL 扩展。'
                : '当前 PHP 未安装 PDO MySQL 扩展。'
        );
    }

    $validator = new Validator();
    if (!$validator->databasePrefix($database['prefix'] ?? null)) {
        throw new RuntimeException('数据库表前缀只能由字母、数字和下划线组成，并且必须以字母开头。');
    }

    foreach (['host', 'database', 'username'] as $field) {
        if (!isset($database[$field]) || trim((string) $database[$field]) === '') {
            throw new RuntimeException('数据库参数缺失：' . $field);
        }
    }

    if (!aq_install_database_host_is_valid((string) $database['host'])) {
        throw new RuntimeException('数据库地址格式不正确，请填写合法的主机名或 IP 地址。');
    }

    if (strlen((string) $database['host']) > 255
        || strlen((string) $database['database']) > 128
        || strlen((string) $database['username']) > 128
        || strlen((string) ($database['password'] ?? '')) > 4096
        || strlen((string) $database['prefix']) > 32
    ) {
        throw new RuntimeException('数据库参数长度超出安全限制。');
    }

    if ((int) ($database['port'] ?? 0) < 1 || (int) ($database['port'] ?? 0) > 65535) {
        throw new RuntimeException('数据库端口必须位于 1-65535 范围内。');
    }
    // ==================== 结束：数据库参数校验 ====================
}

/**
 * 建立真实 PDO 连接并执行 SELECT 1。
 *
 * @param array<string, mixed> $database
 */
function aq_install_database_connect(array $database): PDO
{
    aq_install_database_validate($database);

    // ==================== 开始：统一适配器真实连接 ====================
    $driver = (string) $database['driver'];
    try {
        return Adapter::fromConfig($database)->connect($database);
    } catch (RuntimeException $exception) {
        $previous = $exception->getPrevious();
        if ($previous instanceof PDOException) {
            throw new RuntimeException(
                aq_install_database_error_message($previous, $driver),
                0,
                $previous
            );
        }

        throw $exception;
    }
    // ==================== 结束：统一适配器真实连接 ====================
}

/**
 * 返回真实数据库连接检测详情。
 *
 * @param array<string, mixed> $database
 * @return array{driver:string,server:string,database:string,charset:string,collation:string,existing_tables:list<string>,installation:array<string,mixed>,redis:array<string,mixed>|null}
 */
function aq_install_database_probe(array $database): array
{
    // ==================== 开始：数据库能力探测 ====================
    $pdo = aq_install_database_connect($database);
    $driver = (string) $database['driver'];

    if ($driver === 'pgsql') {
        $server = (string) $pdo->query('SELECT version()')->fetchColumn();
        $databaseName = (string) $pdo->query('SELECT current_database()')->fetchColumn();
        $charset = (string) $pdo->query("SHOW server_encoding")->fetchColumn();
        $collation = (string) $pdo->query("SELECT datcollate FROM pg_database WHERE datname = current_database()")->fetchColumn();
    } else {
        $server = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $databaseName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $charsetStatement = $pdo->query(
            "SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME "
            . "FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = DATABASE()"
        );
        $charsetRow = $charsetStatement->fetch() ?: [];
        $charset = (string) ($charsetRow['DEFAULT_CHARACTER_SET_NAME'] ?? 'Unknown');
        $collation = (string) ($charsetRow['DEFAULT_COLLATION_NAME'] ?? 'Unknown');
    }

    $prefix = (string) $database['prefix'];
    $existingTables = aq_install_database_existing_tables($pdo, $prefix, $driver);
    $installation = aq_install_database_detect_installation($pdo, $prefix, $driver, $existingTables);

    $redis = null;
    $redisConfig = $database['redis'] ?? [];
    if (is_array($redisConfig) && ($redisConfig['enabled'] ?? false) === true) {
        $redis = aq_install_redis_probe($redisConfig);
    }

    return [
        'driver' => $driver,
        'server' => $server !== '' ? $server : 'Unknown',
        'database' => $databaseName,
        'charset' => $charset !== '' ? $charset : 'Unknown',
        'collation' => $collation !== '' ? $collation : 'Unknown',
        'existing_tables' => $existingTables,
        'installation' => $installation,
        'redis' => $redis,
    ];
    // ==================== 结束：数据库能力探测 ====================
}

/**
 * 检测 Redis 可选缓存连接。
 *
 * @param array<string, mixed> $redisConfig
 * @return array{server:string,database:int}
 */
function aq_install_redis_probe(array $redisConfig): array
{
    // ==================== 开始：Redis 真实连接检测 ====================
    if (!extension_loaded('redis') || !class_exists('Redis')) {
        throw new RuntimeException('已选择 Redis，但当前 PHP 未安装 Redis 扩展。');
    }

    $host = trim((string) ($redisConfig['host'] ?? '127.0.0.1'));
    $port = (int) ($redisConfig['port'] ?? 6379);
    $database = (int) ($redisConfig['database'] ?? 0);
    if ($host === '' || $port < 1 || $port > 65535 || $database < 0 || $database > 15) {
        throw new RuntimeException('Redis 参数不正确，请检查地址、端口和数据库编号。');
    }
    if (strlen($host) > 255
        || strlen((string) ($redisConfig['password'] ?? '')) > 4096
        || strlen((string) ($redisConfig['prefix'] ?? '')) > 128
    ) {
        throw new RuntimeException('Redis 参数长度超出安全限制。');
    }

    $stage = 'connect';
    try {
        $redis = new Redis();
        if (!$redis->connect($host, $port, 2.0)) {
            throw new RuntimeException('Redis 连接失败。');
        }

        $stage = 'auth';
        $password = (string) ($redisConfig['password'] ?? '');
        if ($password !== '' && !$redis->auth($password)) {
            throw new RuntimeException('Redis 密码验证失败。');
        }

        $stage = 'select';
        if (!$redis->select($database)) {
            throw new RuntimeException('Redis 数据库选择失败。');
        }

        $stage = 'ping';
        $redis->ping();
        $server = method_exists($redis, 'info') ? ($redis->info('server')['redis_version'] ?? 'Redis') : 'Redis';
        $redis->close();

        return [
            'server' => (string) $server,
            'database' => $database,
        ];
    } catch (Throwable $exception) {
        $message = match ($stage) {
            'auth' => 'Redis 密码验证失败。',
            'select' => 'Redis 数据库选择失败。',
            default => 'Redis 连接失败，请检查地址、端口和服务状态。',
        };
        throw new RuntimeException($message, 0, $exception);
    }
    // ==================== 结束：Redis 真实连接检测 ====================
}

/**
 * 返回可能与 AqTide 冲突的既有表。
 *
 * @return list<string>
 */
function aq_install_database_existing_tables(PDO $pdo, string $prefix, string $driver): array
{
    // ==================== 开始：表前缀冲突检测 ====================
    return array_values((new Adapter($driver))->tables($pdo, $prefix));
    // ==================== 结束：表前缀冲突检测 ====================
}

/**
 * 判断是否为“安装未完成”的 AqTide 部分安装。
 *
 * 只有项目已知表、核心表齐全，且 settings / migrations 仍为空时才允许后续清理；
 * 用户表等其他已写入数据会在界面上明确提示，并要求用户主动确认。
 *
 * @param list<string> $existingTables
 */
function aq_install_database_detect_empty_partial_installation(PDO $pdo, string $prefix, string $driver, array $existingTables): bool
{
    if (!in_array($prefix . 'settings', $existingTables, true)
        || !in_array($prefix . 'migrations', $existingTables, true)
        || !in_array($prefix . 'users', $existingTables, true)
    ) {
        return false;
    }

    $knownSuffixes = [
        'settings',
        'migrations',
        'users',
        'ai_conversations',
        'blog_posts',
        'forum_posts',
        'forums',
        'identity_apps',
        'identity_links',
        'media',
        'notifications',
        'threads',
        'data_subscriptions',
        'data_outbox',
        'data_transfer_jobs',
    ];
    $knownTables = array_map(static fn (string $suffix): string => $prefix . $suffix, $knownSuffixes);
    if (array_diff($existingTables, $knownTables) !== []) {
        return false;
    }

    try {
        foreach ([$prefix . 'settings', $prefix . 'migrations'] as $table) {
            $quotedTable = Schema::quoteIdentifier($table, $driver);
            if ((int) $pdo->query("SELECT COUNT(*) FROM {$quotedTable}")->fetchColumn() !== 0) {
                return false;
            }
        }
    } catch (Throwable) {
        return false;
    }

    return true;
}

/**
 * 判断同前缀数据是否属于可识别的 AqTide 安装。
 *
 * 不只凭表名前缀猜测：必须同时存在 settings / migrations，并且 settings 中
 * 能读到合法版本与 32 位 installation_id，才开放“升级/恢复”和“重新安装”。
 *
 * @param list<string> $existingTables
 * @return array{detected:bool,partial:bool,partial_can_reset:bool,version:string,installation_id:string,site_name:string,site_url:string,locale:string,table_count:int}
 */
function aq_install_database_detect_installation(PDO $pdo, string $prefix, string $driver, array $existingTables): array
{
    $result = [
        'detected' => false,
        'partial' => false,
        'partial_can_reset' => false,
        'version' => '',
        'installation_id' => '',
        'site_name' => '',
        'site_url' => '',
        'locale' => '',
        'table_count' => count($existingTables),
    ];

    if ($existingTables === []) {
        return $result;
    }

    $settingsTableName = $prefix . 'settings';
    $migrationsTableName = $prefix . 'migrations';
    if (!in_array($settingsTableName, $existingTables, true) || !in_array($migrationsTableName, $existingTables, true)) {
        return $result;
    }

    $settingsTable = Schema::quoteIdentifier($settingsTableName, $driver);
    try {
        $statement = $pdo->query(
            "SELECT setting_key, setting_value FROM {$settingsTable} "
            . "WHERE setting_key IN ('system.installed_version','system.installation_id','site.name','site.url','site.locale')"
        );
        $values = [];
        foreach ($statement->fetchAll() ?: [] as $row) {
            if (is_array($row)) {
                $values[(string) ($row['setting_key'] ?? '')] = (string) ($row['setting_value'] ?? '');
            }
        }
    } catch (Throwable) {
        return $result;
    }

    $version = trim((string) ($values['system.installed_version'] ?? ''));
    $installationId = strtolower(trim((string) ($values['system.installation_id'] ?? '')));
    if (preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1
        || preg_match('/^[a-f0-9]{32}$/', $installationId) !== 1
    ) {
        $result['partial'] = true;
        $result['partial_can_reset'] = aq_install_database_detect_empty_partial_installation(
            $pdo,
            $prefix,
            $driver,
            $existingTables
        );
        return $result;
    }

    $result['detected'] = true;
    $result['version'] = $version;
    $result['installation_id'] = $installationId;
    $result['site_name'] = trim((string) ($values['site.name'] ?? ''));
    $result['site_url'] = trim((string) ($values['site.url'] ?? ''));
    $result['locale'] = trim((string) ($values['site.locale'] ?? ''));

    return $result;
}

/**
 * 保留现有数据执行 AqTide Migration，并更新数据库记录的程序版本。
 *
 * @param array<string, mixed> $database
 * @return array<string, mixed> 识别到的既有安装信息
 */
function aq_install_database_recover(
    string $root,
    array $database,
    string $targetVersion,
    ?callable $progress = null
): array {
    $pdo = aq_install_database_connect($database);
    if ($progress !== null) {
        $progress('database_connected', []);
    }

    $redisConfig = $database['redis'] ?? null;
    if (is_array($redisConfig) && ($redisConfig['enabled'] ?? false) === true) {
        aq_install_redis_probe($redisConfig);
        if ($progress !== null) {
            $progress('redis_verified', []);
        }
    }

    $prefix = (string) $database['prefix'];
    $driver = (string) $database['driver'];
    $tables = aq_install_database_existing_tables($pdo, $prefix, $driver);
    $installation = aq_install_database_detect_installation($pdo, $prefix, $driver, $tables);
    if (($installation['detected'] ?? false) !== true) {
        throw new RuntimeException('没有识别到完整的 AqTide 既有安装，禁止执行恢复/升级。');
    }

    $installedVersion = (string) ($installation['version'] ?? '');
    if (version_compare($installedVersion, $targetVersion, '>')) {
        throw new RuntimeException('数据库版本 ' . $installedVersion . ' 高于当前程序 ' . $targetVersion . '，禁止降级覆盖。');
    }

    if ($progress !== null) {
        $progress('existing_verified', [
            'version' => $installedVersion,
            'table_count' => count($tables),
        ]);
    }

    (new Migration($root))->migrate(
        $pdo,
        $prefix,
        $driver,
        static function (int $current, int $total, string $scope, string $migrationVersion, array $createdTables = []) use ($progress): void {
            if ($progress !== null) {
                $progress('migration', [
                    'current' => $current,
                    'total' => $total,
                    'scope' => $scope,
                    'version' => $migrationVersion,
                    'tables' => $createdTables,
                ]);
            }
        },
        static function (
            string $table,
            int $migrationCurrent,
            int $migrationTotal,
            int $tableCurrent,
            int $tableTotal,
            string $scope,
            string $migrationVersion
        ) use ($progress): void {
            if ($progress !== null) {
                $progress('table_created', [
                    'table' => $table,
                    'migration_current' => $migrationCurrent,
                    'migration_total' => $migrationTotal,
                    'table_current' => $tableCurrent,
                    'table_total' => $tableTotal,
                    'scope' => $scope,
                    'version' => $migrationVersion,
                ]);
            }
        }
    );

    $settingsTable = Schema::quoteIdentifier($prefix . 'settings', $driver);
    $updates = [
        'system.installed_version' => $targetVersion,
        'system.last_recovered_at' => gmdate('c'),
    ];
    foreach ($updates as $key => $value) {
        // 不依赖 UPDATE rowCount 判断记录是否存在：MySQL 在“值未变化”时可能返回 0。
        $exists = $pdo->prepare("SELECT 1 FROM {$settingsTable} WHERE setting_key = :key");
        $exists->execute([':key' => $key]);
        if ($exists->fetchColumn() !== false) {
            $update = $pdo->prepare("UPDATE {$settingsTable} SET setting_value = :value WHERE setting_key = :key");
            $update->execute([':key' => $key, ':value' => $value]);
            continue;
        }

        $insert = $pdo->prepare("INSERT INTO {$settingsTable} (setting_key,setting_value,autoload) VALUES (:key,:value,1)");
        $insert->execute([':key' => $key, ':value' => $value]);
    }

    if ($progress !== null) {
        $progress('database_recovered', ['version' => $targetVersion]);
    }

    $installation['version'] = $targetVersion;
    return $installation;
}

/**
 * 清空已经通过 AqTide 签名识别的同前缀数据表。
 *
 * 此函数只用于用户显式选择“重新安装”后的最终事务；未知同前缀表永远不删。
 *
 * @param array<string, mixed> $database
 * @return list<string> 实际删除的表
 */
function aq_install_database_reset_existing(array $database): array
{
    $pdo = aq_install_database_connect($database);
    $prefix = (string) $database['prefix'];
    $driver = (string) $database['driver'];
    $tables = aq_install_database_existing_tables($pdo, $prefix, $driver);
    $installation = aq_install_database_detect_installation($pdo, $prefix, $driver, $tables);
    if (($installation['detected'] ?? false) !== true
        && ($installation['partial_can_reset'] ?? false) !== true
    ) {
        throw new RuntimeException('当前同前缀数据未通过 AqTide 安装签名校验，拒绝执行重新安装清空。');
    }

    // 逐表删除，避免拼接任意用户输入；表名均来自数据库元数据且再经过驱动标识符转义。
    // MySQL / MariaDB 的外键依赖顺序不稳定，重新安装期间暂时关闭当前连接的外键检查，结束后必须恢复。
    $foreignKeyChecksDisabled = false;
    try {
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            $foreignKeyChecksDisabled = true;
        }

        foreach (array_reverse($tables) as $table) {
            $quoted = Schema::quoteIdentifier($table, $driver);
            $sql = $driver === 'pgsql'
                ? "DROP TABLE IF EXISTS {$quoted} CASCADE"
                : "DROP TABLE IF EXISTS {$quoted}";
            $pdo->exec($sql);
        }
    } finally {
        if ($foreignKeyChecksDisabled) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    return $tables;
}


/**
 * 校验站点与管理员配置。
 *
 * 该校验必须在任何建表写入前执行，避免“参数无效但 Schema 已创建”的半安装状态。
 *
 * @param array<string, mixed> $source
 * @return array{site_name:string,site_url:string,admin_user:string,admin_email:string,admin_password:string}
 */
function aq_install_site_payload(array $source, bool $requirePasswordConfirmation = false): array
{
    $siteName = trim((string) ($source['site_name'] ?? 'AqTide'));
    $siteUrl = rtrim(trim((string) ($source['site_url'] ?? aq_install_detect_site_url())), '/');
    $adminUsername = trim((string) ($source['admin_user'] ?? ''));
    $adminEmail = trim((string) ($source['admin_email'] ?? ''));
    $adminPassword = (string) ($source['admin_password'] ?? '');
    $adminPasswordConfirm = (string) ($source['admin_password_confirm'] ?? '');

    if ($siteName === '' || mb_strlen($siteName) > 120) {
        throw new RuntimeException('站点名称不能为空，并且不能超过 120 个字符。');
    }
    $siteScheme = strtolower((string) (parse_url($siteUrl, PHP_URL_SCHEME) ?: ''));
    if (strlen($siteUrl) > 2048
        || filter_var($siteUrl, FILTER_VALIDATE_URL) === false
        || !in_array($siteScheme, ['http', 'https'], true)
    ) {
        throw new RuntimeException('站点 URL 格式不正确，只允许 http/https。');
    }
    $adminUsernameLength = mb_strlen($adminUsername, 'UTF-8');
    if ($adminUsernameLength < 1 || $adminUsernameLength > 64) {
        throw new RuntimeException('管理员用户名长度必须为 1-64 个字符。');
    }
    // 参考 Discuz 成熟用户名边界：允许中文等 Unicode 字符，但拒绝控制字符与高风险分隔符。
    if (preg_match('/[\x00-\x1F\x7F]/u', $adminUsername) === 1) {
        throw new RuntimeException('管理员用户名不能包含控制字符。');
    }
    foreach (['%', ',', '*', '"', '<', '>', '&', "'"] as $forbiddenCharacter) {
        if (str_contains($adminUsername, $forbiddenCharacter)) {
            throw new RuntimeException('管理员用户名包含不允许使用的特殊字符。');
        }
    }
    if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
        throw new RuntimeException('管理员邮箱格式不正确。');
    }
    $adminPasswordLength = mb_strlen($adminPassword, 'UTF-8');
    if ($adminPasswordLength < 8 || $adminPasswordLength > 128) {
        throw new RuntimeException('管理员密码长度必须为 8-128 个字符。');
    }
    if ($requirePasswordConfirmation && !hash_equals($adminPassword, $adminPasswordConfirm)) {
        throw new RuntimeException('两次管理员密码输入不一致，请重新确认。');
    }

    return [
        'site_name' => $siteName,
        'site_url' => $siteUrl,
        'admin_user' => $adminUsername,
        'admin_email' => $adminEmail,
        'admin_password' => $adminPassword,
    ];
}

/**
 * 创建 AqTide 初始表、初始设置并写入首位管理员。
 *
 * @param array<string, mixed> $database
 */
function aq_install_database_initialize(
    string $root,
    array $database,
    string $siteName,
    string $siteUrl,
    string $locale,
    string $adminUsername,
    string $adminEmail,
    string $adminPassword,
    string $installationId,
    string $version,
    ?callable $progress = null
): void {
    // 任何数据库写入之前先完成站点/管理员校验。
    $site = aq_install_site_payload([
        'site_name' => $siteName,
        'site_url' => $siteUrl,
        'admin_user' => $adminUsername,
        'admin_email' => $adminEmail,
        'admin_password' => $adminPassword,
    ]);
    $siteName = $site['site_name'];
    $siteUrl = $site['site_url'];
    $adminUsername = $site['admin_user'];
    $adminEmail = $site['admin_email'];
    $adminPassword = $site['admin_password'];

    $pdo = aq_install_database_connect($database);
    if ($progress !== null) {
        $progress('database_connected', []);
    }
    $prefix = (string) $database['prefix'];
    $driver = (string) $database['driver'];

    // ==================== 开始：可选 Redis 安装前复验 ====================
    $redisConfig = $database['redis'] ?? null;
    if (is_array($redisConfig) && ($redisConfig['enabled'] ?? false) === true) {
        aq_install_redis_probe($redisConfig);
        if ($progress !== null) {
            $progress('redis_verified', []);
        }
    }
    // ==================== 结束：可选 Redis 安装前复验 ====================

    // ==================== 开始：已有数据保护 ====================
    $existingTables = aq_install_database_existing_tables($pdo, $prefix, $driver);
    if ($existingTables !== []) {
        throw new RuntimeException(
            '当前数据库已经存在同前缀数据表：'
            . implode('、', array_slice($existingTables, 0, 5))
            . (count($existingTables) > 5 ? ' 等' : '')
            . '。为避免覆盖已有数据，请更换表前缀或使用空数据库。'
        );
    }
    // ==================== 结束：已有数据保护 ====================
    if ($progress !== null) {
        $progress('database_empty', []);
    }

    // ==================== 开始：统一 Schema 初始化 ====================
    (new Migration($root))->migrate(
        $pdo,
        $prefix,
        $driver,
        static function (int $current, int $total, string $scope, string $migrationVersion, array $createdTables = []) use ($progress): void {
            if ($progress !== null) {
                $progress('migration', [
                    'current' => $current,
                    'total' => $total,
                    'scope' => $scope,
                    'version' => $migrationVersion,
                    'tables' => $createdTables,
                ]);
            }
        },
        static function (
            string $table,
            int $migrationCurrent,
            int $migrationTotal,
            int $tableCurrent,
            int $tableTotal,
            string $scope,
            string $migrationVersion
        ) use ($progress): void {
            if ($progress !== null) {
                $progress('table_created', [
                    'table' => $table,
                    'migration_current' => $migrationCurrent,
                    'migration_total' => $migrationTotal,
                    'table_current' => $tableCurrent,
                    'table_total' => $tableTotal,
                    'scope' => $scope,
                    'version' => $migrationVersion,
                ]);
            }
        }
    );
    // ==================== 结束：统一 Schema 初始化 ====================


    // ==================== 开始：初始化站点设置与管理员 ====================
    $settingsTable = Schema::quoteIdentifier($prefix . 'settings', $driver);
    $usersTable = Schema::quoteIdentifier($prefix . 'users', $driver);

    try {
        $pdo->beginTransaction();

        $settingSql = "INSERT INTO {$settingsTable} "
            . "(setting_key,setting_value,autoload) VALUES (:key,:value,1)";
        $settingStatement = $pdo->prepare($settingSql);

        if ($progress !== null) {
            $progress('settings_started', []);
        }

        foreach ([
            'site.name' => $siteName,
            'site.url' => $siteUrl,
            'site.locale' => $locale,
            'system.installation_id' => $installationId,
            'system.installed_at' => gmdate('c'),
            'system.installed_version' => $version,
        ] as $key => $value) {
            $settingStatement->execute([
                ':key' => $key,
                ':value' => $value,
            ]);
        }

        if ($progress !== null) {
            $progress('settings_written', []);
        }

        $userSql = "INSERT INTO {$usersTable} "
            . "(username,email,password_hash,role,status,created_at,updated_at) "
            . "VALUES (:username,:email,:password,'super_administrator','active',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)";

        $userStatement = $pdo->prepare($userSql);
        $userStatement->execute([
            ':username' => $adminUsername,
            ':email' => $adminEmail,
            ':password' => password_hash($adminPassword, PASSWORD_DEFAULT),
        ]);

        if ($progress !== null) {
            $progress('administrator_written', []);
        }

        $pdo->commit();
        if ($progress !== null) {
            $progress('database_initialized', []);
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw new RuntimeException('初始化站点设置或管理员失败。', 0, $exception);
    }
    // ==================== 结束：初始化站点设置与管理员 ====================
}

/**
 * 将 PDO 异常转换为适合安装页面显示的安全错误信息。
 */
function aq_install_database_error_message(PDOException $exception, string $driver = 'mysql'): string
{
    $message = strtolower($exception->getMessage());

    if (str_contains($message, 'access denied') || str_contains($message, 'password authentication failed')) {
        return '数据库拒绝登录，请检查用户名和密码。';
    }
    if (str_contains($message, 'unknown database') || str_contains($message, 'does not exist')) {
        return '数据库不存在，请先在面板中创建数据库。';
    }
    if (str_contains($message, 'connection refused') || str_contains($message, 'no connection')) {
        return '无法连接数据库服务，请检查数据库地址、端口以及服务状态。';
    }
    if (str_contains($message, 'php_network_getaddresses') || str_contains($message, 'name or service not known')) {
        return '无法解析数据库主机地址，请检查数据库地址。';
    }

    return $driver === 'pgsql'
        ? 'PostgreSQL 连接失败，请检查地址、端口、数据库名与账号权限。'
        : '数据库连接失败，请检查数据库地址、端口、数据库名与账号权限。';
}


/**
 * 将真实数据库 / Redis 探测异常归类到具体表单字段。
 *
 * 这里不解析并回显完整底层异常，避免泄露主机路径、DSN 或驱动细节；
 * 只返回稳定错误代码和可高亮的字段名，由 Installer i18n 负责最终提示文本。
 *
 */
/**
 * Use native driver diagnostics before falling back to localized text matching.
 *
 * @return array{code:string,fields:list<string>}|null
 */
function aq_install_precise_connection_error_context(Throwable $exception): ?array
{
    $messages = [];
    $nativeCodes = [];
    $sqlStates = [];
    $cursor = $exception;

    while ($cursor instanceof Throwable) {
        $messages[] = strtolower($cursor->getMessage());
        $code = strtoupper((string) $cursor->getCode());
        if ($code !== '' && $code !== '0') {
            $nativeCodes[] = $code;
        }

        if ($cursor instanceof PDOException) {
            $errorInfo = $cursor->errorInfo ?? null;
            if (is_array($errorInfo)) {
                if (isset($errorInfo[0]) && is_string($errorInfo[0])) {
                    $sqlStates[] = strtoupper($errorInfo[0]);
                }
                if (isset($errorInfo[1]) && (is_int($errorInfo[1]) || is_string($errorInfo[1]))) {
                    $nativeCodes[] = strtoupper((string) $errorInfo[1]);
                }
                if (isset($errorInfo[2]) && is_string($errorInfo[2])) {
                    $messages[] = strtolower($errorInfo[2]);
                }
            }
        }

        $cursor = $cursor->getPrevious();
    }

    $full = implode(' | ', $messages);
    $codes = array_fill_keys($nativeCodes, true);
    $states = array_fill_keys($sqlStates, true);
    $has = static fn (string ...$needles): bool => array_reduce(
        $needles,
        static fn (bool $found, string $needle): bool => $found || str_contains($full, strtolower($needle)),
        false
    );

    if ($has('数据库地址格式不正确', 'database host format is invalid')) {
        return ['code' => 'db_host_invalid', 'fields' => ['db_host']];
    }

    $isRedis = str_contains($full, 'redis');
    if ($isRedis) {
        if ($has('extension', 'not loaded')) {
            return ['code' => 'generic', 'fields' => []];
        }
        if ($has('wrongpass', 'noauth', 'authentication failed', '密码验证失败')) {
            return ['code' => 'redis_auth', 'fields' => ['redis_password']];
        }
        if ($has('select failed', 'database selection failed', '数据库选择失败')) {
            return ['code' => 'redis_database', 'fields' => ['redis_database']];
        }
        if ($has('getaddrinfo', 'name or service not known', 'could not resolve', 'could not translate host name')) {
            return ['code' => 'redis_host', 'fields' => ['redis_host']];
        }
        if ($has('connection refused', 'actively refused')) {
            return ['code' => 'redis_port', 'fields' => ['redis_port']];
        }
        if ($has('timed out', 'timeout')) {
            return ['code' => 'redis_connect', 'fields' => ['redis_host', 'redis_port']];
        }

        return ['code' => 'redis_connect', 'fields' => ['redis_host', 'redis_port']];
    }

    // MySQL and PostgreSQL do not reveal whether an authentication failure
    // came from the username or password, so this remains one credential group.
    if ((isset($codes['1045']) || isset($states['28P01'])
        || $has('access denied for user', 'password authentication failed', 'authentication failed'))
        && !$has('to database', 'permission denied for database')
    ) {
        return ['code' => 'db_auth', 'fields' => ['db_user', 'db_password']];
    }

    // The account authenticated, but it has no access to the selected database.
    if (isset($codes['1044']) || isset($states['42501'])
        || ($has('access denied') && $has('to database', 'permission denied for database'))
    ) {
        return ['code' => 'db_privilege', 'fields' => ['db_user']];
    }

    if (isset($codes['1049'])
        || isset($states['3D000'])
        || $has('unknown database', 'database does not exist', 'does not exist')
    ) {
        return ['code' => 'db_name', 'fields' => ['db_name']];
    }

    if ($has('php_network_getaddresses', 'getaddrinfo', 'unknown mysql server host', 'name or service not known', 'could not translate host name', 'could not resolve')) {
        return ['code' => 'db_host', 'fields' => ['db_host']];
    }

    // A refused endpoint means the host resolved but no service accepted the port.
    if ($has('connection refused', 'actively refused')) {
        return ['code' => 'db_port', 'fields' => ['db_port']];
    }

    if (isset($codes['2002']) || isset($codes['2003'])) {
        return ['code' => 'db_port', 'fields' => ['db_port']];
    }

    if ($has('timed out', 'timeout')) {
        return ['code' => 'db_connect', 'fields' => ['db_host', 'db_port']];
    }

    if (isset($states['08001']) || isset($states['08006'])) {
        return ['code' => 'db_connect', 'fields' => ['db_host', 'db_port']];
    }

    return null;
}

/**
 * @return array{code:string,fields:list<string>}
 */
function aq_install_connection_error_context(Throwable $exception): array
{
    $precise = aq_install_precise_connection_error_context($exception);
    if ($precise !== null) {
        return $precise;
    }

    // ==================== 开始：连接异常字段归类 ====================
    $messages = [];
    $cursor = $exception;
    while ($cursor instanceof Throwable) {
        $messages[] = $cursor->getMessage();
        $cursor = $cursor->getPrevious();
    }
    $full = implode(' | ', $messages);
    $lower = strtolower($full);

    if (str_contains($full, 'Redis')) {
        if (str_contains($full, '密码验证失败')
            || str_contains($lower, 'wrongpass')
            || str_contains($lower, 'noauth')
            || str_contains($lower, 'authentication')
        ) {
            return ['code' => 'redis_auth', 'fields' => ['redis_password']];
        }
        if (str_contains($full, '数据库选择失败') || str_contains($lower, 'select')) {
            return ['code' => 'redis_database', 'fields' => ['redis_database']];
        }
        if (str_contains($lower, 'getaddrinfo')
            || str_contains($lower, 'name or service not known')
            || str_contains($lower, 'could not resolve')
        ) {
            return ['code' => 'redis_host', 'fields' => ['redis_host']];
        }
        return ['code' => 'redis_connect', 'fields' => ['redis_host', 'redis_port']];
    }

    if (str_contains($full, '数据库参数缺失：host')) {
        return ['code' => 'db_host', 'fields' => ['db_host']];
    }
    if (str_contains($full, '数据库参数缺失：database')) {
        return ['code' => 'db_name', 'fields' => ['db_name']];
    }
    if (str_contains($full, '数据库参数缺失：username')) {
        return ['code' => 'db_auth', 'fields' => ['db_user']];
    }
    if (str_contains($full, '数据库端口必须位于')) {
        return ['code' => 'db_port', 'fields' => ['db_port']];
    }
    if (str_contains($full, '数据库表前缀')) {
        return ['code' => 'db_prefix', 'fields' => ['db_prefix']];
    }
    if (str_contains($full, '数据库拒绝登录')
        || str_contains($lower, 'access denied')
        || str_contains($lower, 'password authentication failed')
        || str_contains($lower, 'authentication failed')
    ) {
        return ['code' => 'db_auth', 'fields' => ['db_user', 'db_password']];
    }
    if (str_contains($full, '数据库不存在')
        || str_contains($lower, 'unknown database')
        || str_contains($lower, 'database') && str_contains($lower, 'does not exist')
    ) {
        return ['code' => 'db_name', 'fields' => ['db_name']];
    }
    if (str_contains($full, '无法解析数据库主机地址')
        || str_contains($lower, 'php_network_getaddresses')
        || str_contains($lower, 'name or service not known')
        || str_contains($lower, 'could not translate host name')
    ) {
        return ['code' => 'db_host', 'fields' => ['db_host']];
    }
    if (str_contains($full, '无法连接数据库服务')
        || str_contains($lower, 'connection refused')
        || str_contains($lower, 'no connection')
        || str_contains($lower, 'timed out')
        || str_contains($lower, 'timeout')
    ) {
        return ['code' => 'db_connect', 'fields' => ['db_host', 'db_port']];
    }

    return ['code' => 'generic', 'fields' => []];
    // ==================== 结束：连接异常字段归类 ====================
}
