<?php
declare(strict_types=1);

namespace AqTide\App\Console;

use AqTide\Core\Application;
use AqTide\Core\Database\Migration;
use AqTide\Core\Database\Transfer;
use AqTide\Core\Filesystem;
use RuntimeException;
use Throwable;

/**
 * AqTide CLI Application。
 */
final class Console
{
    public static function run(Application $app, array $argv): int
    {
        $command = $argv[1] ?? 'about';

        // ==================== 开始：CLI 命令分发 ====================
        return match ($command) {
            'about' => self::about($app),
            'system:status' => self::status($app),
            'cache:clear' => self::clearCache($app),
            'template:compile' => self::compileTemplates($app),
            'database:upgrade' => self::upgradeDatabase($app),
            'database:migrate' => self::migrateDatabase($app, array_slice($argv, 2)),
            'identity:app:create' => self::createIdentityApp($app, array_slice($argv, 2)),
            'identity:app:list' => self::listIdentityApps($app),
            'identity:link' => self::linkIdentity($app, array_slice($argv, 2)),
            'data:subscription:add' => self::addSubscription($app, array_slice($argv, 2)),
            'data:subscription:list' => self::listSubscriptions($app),
            'data:publish' => self::publishDataEvent($app, array_slice($argv, 2)),
            'data:connector:list' => self::listConnectors($app),
            'extension:center:status' => self::extensionCenterStatus($app),
            'extension:center:search' => self::extensionCenterSearch($app, array_slice($argv, 2)),
            'extension:center:install' => self::extensionCenterInstall($app, array_slice($argv, 2)),
            default => self::unknown($command),
        };
        // ==================== 结束：CLI 命令分发 ====================
    }

    private static function about(Application $app): int
    {
        fwrite(
            STDOUT,
            'AqTide ' . $app->config()->get('app.version', '0.1.69') . PHP_EOL
        );

        return 0;
    }

    private static function status(Application $app): int
    {
        $app->boot();
        fwrite(STDOUT, "AqTide 状态：正常\n");
        fwrite(STDOUT, 'PHP：' . PHP_VERSION . PHP_EOL);
        fwrite(STDOUT, '版本：' . $app->config()->get('app.version', '0.1.69') . PHP_EOL);
        fwrite(STDOUT, '数据库：' . $app->database()->driver() . PHP_EOL);

        return 0;
    }

    private static function clearCache(Application $app): int
    {
        $filesystem = new Filesystem();
        $filesystem->clearDirectory($app->root() . '/storage/cache');
        fwrite(STDOUT, "缓存已清理。\n");

        return 0;
    }

    private static function compileTemplates(Application $app): int
    {
        $app->boot();
        $count = 0;
        $theme = (string) $app->config()->get('theme.active', 'default');

        $themeRoot = $app->root() . '/extensions/themes/' . $theme;
        foreach ([
            [$themeRoot, ''],
            [$themeRoot . '/units', 'units/'],
        ] as [$directory, $prefix]) {
            if (!is_dir($directory)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(
                    $directory,
                    \FilesystemIterator::SKIP_DOTS
                )
            );

            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $path = $file->getPathname();
                $relative = str_replace('\\', '/', substr($path, strlen($directory) + 1, -4));
                if ($prefix === '' && in_array(strtok($relative, '/'), ['units', 'i18n'], true)) {
                    continue;
                }

                $app->template()->render($prefix . $relative, $app->publicContext());
                $count++;
            }
        }

        foreach (['common', 'forum', 'blog', 'ai', 'editor'] as $bundle) {
            $app->themeAssets()->url('css', $bundle, $theme);
        }
        foreach (['common', 'forum', 'blog', 'ai', 'editor'] as $bundle) {
            $app->themeAssets()->url('js', $bundle, $theme);
        }

        fwrite(STDOUT, 'AqTpl 与主题资源编译完成：' . $count . " 个 View。\n");

        return 0;
    }

    /**
     * 将当前站点数据库升级到当前源码要求的 Core / Module Schema。
     */
    private static function upgradeDatabase(Application $app): int
    {
        // ==================== 开始：数据库版本升级 ====================
        try {
            $database = $app->database();
            (new Migration($app->root()))->migrate(
                $database->connection()->pdo(),
                $database->prefix(),
                $database->driver()
            );
            fwrite(STDOUT, "数据库 Schema 已升级到当前 AqTide 版本。\n");
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, '数据库升级失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
        // ==================== 结束：数据库版本升级 ====================
    }

    /**
     * 创建统一身份外部应用。
     *
     * @param list<string> $arguments
     */
    private static function createIdentityApp(Application $app, array $arguments): int
    {
        // ==================== 开始：身份应用 CLI 创建 ====================
        $options = self::parseOptions($arguments);
        $name = trim((string) ($options['name'] ?? ''));
        $callback = trim((string) ($options['callback'] ?? ''));
        if ($name === '') {
            fwrite(STDERR, "必须通过 --name 指定应用名称。\n");
            return 1;
        }

        try {
            $credentials = $app->identity()->createApplication($name, $callback);
            fwrite(STDOUT, "身份应用创建成功。Secret 只显示这一次，请立即安全保存。\n");
            fwrite(STDOUT, 'App Key：' . $credentials['app_key'] . PHP_EOL);
            fwrite(STDOUT, 'Secret：' . $credentials['secret'] . PHP_EOL);
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, '身份应用创建失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
        // ==================== 结束：身份应用 CLI 创建 ====================
    }

    private static function listIdentityApps(Application $app): int
    {
        try {
            $items = $app->identity()->applications();
            if ($items === []) {
                fwrite(STDOUT, "尚未注册身份应用。\n");
                return 0;
            }

            foreach ($items as $item) {
                fwrite(STDOUT, sprintf(
                    "%s\t%s\t%s\t%s\n",
                    (string) ($item['app_key'] ?? ''),
                    (string) ($item['name'] ?? ''),
                    (string) ($item['status'] ?? ''),
                    (string) ($item['callback_url'] ?? '')
                ));
            }

            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, '读取身份应用失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
    }

    /**
     * 绑定外部身份到 AqTide 本地用户。
     *
     * @param list<string> $arguments
     */
    private static function linkIdentity(Application $app, array $arguments): int
    {
        // ==================== 开始：外部身份 CLI 绑定 ====================
        $options = self::parseOptions($arguments);
        $userId = (int) ($options['user'] ?? 0);
        $provider = trim((string) ($options['provider'] ?? ''));
        $externalId = trim((string) ($options['external-id'] ?? ''));
        $externalUsername = trim((string) ($options['external-username'] ?? ''));

        if ($userId < 1 || $provider === '' || $externalId === '') {
            fwrite(STDERR, "必须提供 --user、--provider 与 --external-id。\n");
            return 1;
        }

        try {
            $app->identity()->linkExternalIdentity(
                $userId,
                $provider,
                $externalId,
                $externalUsername
            );
            fwrite(STDOUT, "外部身份绑定完成。\n");
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, '外部身份绑定失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
        // ==================== 结束：外部身份 CLI 绑定 ====================
    }

    /**
     * @param list<string> $arguments
     */
    private static function addSubscription(Application $app, array $arguments): int
    {
        // ==================== 开始：数据订阅 CLI 创建 ====================
        $options = self::parseOptions($arguments);
        $name = trim((string) ($options['name'] ?? ''));
        $topic = trim((string) ($options['topic'] ?? ''));
        $target = trim((string) ($options['target'] ?? ''));

        if ($name === '' || $topic === '' || $target === '') {
            fwrite(STDERR, "必须提供 --name、--topic 与 --target。\n");
            return 1;
        }

        try {
            $app->dataSubscriptions()->create($name, $topic, $target);
            fwrite(STDOUT, "数据订阅已创建。\n");
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, '创建数据订阅失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
        // ==================== 结束：数据订阅 CLI 创建 ====================
    }

    private static function listSubscriptions(Application $app): int
    {
        try {
            $items = $app->dataSubscriptions()->all();
            if ($items === []) {
                fwrite(STDOUT, "尚未创建数据订阅。\n");
                return 0;
            }

            foreach ($items as $item) {
                fwrite(STDOUT, sprintf(
                    "%s\t%s\t%s\t%s\n",
                    (string) ($item['id'] ?? ''),
                    (string) ($item['topic'] ?? ''),
                    (string) ($item['target'] ?? ''),
                    (string) ($item['status'] ?? '')
                ));
            }

            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, '读取数据订阅失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
    }

    /**
     * 发布一条数据订阅事件，用于开发和运维验证 Outbox 链路。
     *
     * @param list<string> $arguments
     */
    private static function publishDataEvent(Application $app, array $arguments): int
    {
        // ==================== 开始：数据事件 CLI 发布 ====================
        $options = self::parseOptions($arguments);
        $topic = trim((string) ($options['topic'] ?? ''));
        $json = (string) ($options['json'] ?? '{}');
        if ($topic === '') {
            fwrite(STDERR, "必须通过 --topic 指定事件 Topic。\n");
            return 1;
        }

        try {
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($payload)) {
                throw new RuntimeException('事件 JSON 必须解析为对象或数组。');
            }

            $created = $app->dataSubscriptions()->publish($topic, $payload);
            fwrite(STDOUT, 'Outbox 已创建：' . $created . " 条。\n");
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, '发布数据事件失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
        // ==================== 结束：数据事件 CLI 发布 ====================
    }

    private static function listConnectors(Application $app): int
    {
        $items = $app->dataConnectors()->describe();
        if ($items === []) {
            fwrite(STDOUT, "当前没有启用外部数据连接器。\n");
            return 0;
        }

        foreach ($items as $id => $item) {
            $capabilities = $item['capabilities'];
            fwrite(STDOUT, sprintf(
                "%s\t%s\timport=%s export=%s identity=%s\n",
                $id,
                $item['label'],
                $capabilities['import'] ? 'yes' : 'no',
                $capabilities['export'] ? 'yes' : 'no',
                $capabilities['identity'] ? 'yes' : 'no'
            ));
        }

        return 0;
    }

    /**
     * 将当前站点数据迁移到另一个受支持数据库。
     *
     * 示例：
     * php bin/aqtide database:migrate --driver=mysql --host=127.0.0.1 \
     *   --port=3306 --database=aqtide_new --username=root --prefix=aq_ --activate
     *
     * 密码建议通过环境变量 AQTIDE_DB_PASSWORD 提供，避免写入 Shell 历史。
     *
     * @param list<string> $arguments
     */
    private static function migrateDatabase(Application $app, array $arguments): int
    {
        // ==================== 开始：数据库切换参数解析 ====================
        $options = self::parseOptions($arguments);
        $current = $app->config()->get('database', []);
        if (!is_array($current) || trim((string) ($current['database'] ?? '')) === '') {
            fwrite(STDERR, "当前站点数据库配置不存在，无法迁移。\n");
            return 1;
        }

        $driver = strtolower((string) ($options['driver'] ?? ''));
        if (!in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            fwrite(STDERR, "必须通过 --driver 指定 mysql、mariadb 或 pgsql。\n");
            return 1;
        }

        $defaultPort = $driver === 'pgsql' ? 5432 : 3306;
        $target = [
            'driver' => $driver,
            'host' => (string) ($options['host'] ?? '127.0.0.1'),
            'port' => (int) ($options['port'] ?? $defaultPort),
            'database' => (string) ($options['database'] ?? ''),
            'username' => (string) ($options['username'] ?? ''),
            'password' => (string) ($options['password'] ?? getenv('AQTIDE_DB_PASSWORD') ?: ''),
            'prefix' => (string) ($options['prefix'] ?? ($current['prefix'] ?? 'aq_')),
            'charset' => $driver === 'pgsql' ? 'UTF8' : 'utf8mb4',
        ];

        if ($target['database'] === '' || $target['username'] === '') {
            fwrite(STDERR, "目标数据库必须提供 --database 与 --username。\n");
            return 1;
        }
        // ==================== 结束：数据库切换参数解析 ====================

        // ==================== 开始：跨数据库迁移与验证 ====================
        try {
            fwrite(STDOUT, sprintf(
                "准备迁移：%s → %s\n",
                (string) ($current['driver'] ?? 'mysql'),
                $driver
            ));

            $report = (new Transfer($app->root()))->migrate($current, $target);

            fwrite(STDOUT, sprintf(
                "数据迁移完成：%d 张表，%d 行数据。\n",
                $report['tables'],
                $report['rows']
            ));

            foreach ($report['details'] as $table => $rows) {
                fwrite(STDOUT, sprintf("  - %s：%d 行\n", $table, $rows));
            }

            if (!isset($options['activate'])) {
                fwrite(STDOUT, "目标数据库已验证，但尚未切换站点配置。\n");
                fwrite(STDOUT, "确认无误后重新执行并增加 --activate 才会切换 aq-config.php。\n");
                return 0;
            }

            self::activateDatabaseConfig($app->root(), $target);
            fwrite(STDOUT, "aq-config.php 已原子切换到目标数据库。旧配置已安全备份。\n");

            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, '数据库迁移失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
        // ==================== 结束：跨数据库迁移与验证 ====================
    }


    /**
     * 显示 AqTideEC 扩展中心连接状态。
     */
    private static function extensionCenterStatus(Application $app): int
    {
        // ==================== 开始：AEC 状态检查 ====================
        if (!$app->extensionStore()->configured()) {
            fwrite(STDOUT, "AEC 扩展中心尚未配置。请在 aq-config.php 设置 extension_center。\n");
            return 0;
        }

        try {
            $meta = $app->extensionStore()->meta();
            fwrite(STDOUT, sprintf(
                "AEC 已连接：%s %s，协议 %s\n",
                (string) ($meta['product'] ?? 'AqTideEC'),
                (string) ($meta['version'] ?? '?'),
                (string) ($meta['protocol'] ?? '?')
            ));
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, 'AEC 连接失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
        // ==================== 结束：AEC 状态检查 ====================
    }

    /** @param list<string> $arguments */
    private static function extensionCenterSearch(Application $app, array $arguments): int
    {
        $options = self::parseOptions($arguments);
        try {
            $items = $app->extensionStore()->catalog(
                (string) ($options['q'] ?? ''),
                (string) ($options['type'] ?? '')
            );
            if ($items === []) {
                fwrite(STDOUT, "AEC 没有匹配扩展。\n");
                return 0;
            }
            foreach ($items as $item) {
                fwrite(STDOUT, sprintf(
                    "%s\t%s\t%s\tv%s\n",
                    (string) ($item['slug'] ?? ''),
                    (string) ($item['type'] ?? ''),
                    (string) ($item['name'] ?? ''),
                    (string) ($item['current_version'] ?? '')
                ));
            }
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, 'AEC 搜索失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
    }

    /** @param list<string> $arguments */
    private static function extensionCenterInstall(Application $app, array $arguments): int
    {
        $options = self::parseOptions($arguments);
        $slug = trim((string) ($options['slug'] ?? ''));
        if ($slug === '') {
            fwrite(STDERR, "必须通过 --slug 指定 AEC 扩展 Slug。\n");
            return 1;
        }
        try {
            $manifest = $app->packageInstaller()->install($slug);
            fwrite(STDOUT, sprintf(
                "AEC 扩展安装完成：%s %s (%s)\n",
                (string) ($manifest['name'] ?? $manifest['id'] ?? $slug),
                (string) ($manifest['version'] ?? ''),
                (string) ($manifest['type'] ?? '')
            ));
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, 'AEC 安装失败：' . $exception->getMessage() . PHP_EOL);
            return 1;
        }
    }

    /**
     * @param list<string> $arguments
     * @return array<string, string|bool>
     */
    private static function parseOptions(array $arguments): array
    {
        $options = [];
        foreach ($arguments as $argument) {
            if (!str_starts_with($argument, '--')) {
                continue;
            }

            $body = substr($argument, 2);
            if (!str_contains($body, '=')) {
                $options[$body] = true;
                continue;
            }

            [$key, $value] = explode('=', $body, 2);
            $options[$key] = $value;
        }

        return $options;
    }

    /**
     * 迁移验证通过后原子切换 aq-config.php 中的 database 节点。
     *
     * @param array<string, mixed> $database
     */
    private static function activateDatabaseConfig(string $root, array $database): void
    {
        // ==================== 开始：数据库配置原子切换 ====================
        $file = $root . '/aq-config.php';
        if (!is_file($file)) {
            throw new RuntimeException('aq-config.php 不存在，无法切换数据库。');
        }

        $config = require $file;
        if (!is_array($config)) {
            throw new RuntimeException('aq-config.php 格式无效。');
        }

        $backupDirectory = $root . '/storage/private/database-switch';
        if (!is_dir($backupDirectory) && !mkdir($backupDirectory, 0750, true) && !is_dir($backupDirectory)) {
            throw new RuntimeException('无法创建数据库切换备份目录。');
        }

        $backup = $backupDirectory . '/aq-config.' . date('Ymd-His') . '.php';
        if (!copy($file, $backup)) {
            throw new RuntimeException('无法备份当前 aq-config.php。');
        }
        @chmod($backup, 0600);

        $config['database'] = $database;
        $content = "<?php\ndeclare(strict_types=1);\n\n"
            . "/**\n * AqTide 当前站点实例配置。\n *\n * 此文件由 AqTide 管理；升级程序不得覆盖。\n */\n"
            . 'return ' . var_export($config, true) . ";\n";

        $temp = $root . '/.aq-config.switching.' . bin2hex(random_bytes(8)) . '.php';
        if (file_put_contents($temp, $content, LOCK_EX) === false) {
            throw new RuntimeException('无法写入数据库切换临时配置。');
        }
        @chmod($temp, 0600);

        if (!rename($temp, $file)) {
            @unlink($temp);
            throw new RuntimeException('aq-config.php 原子切换失败。');
        }
        @chmod($file, 0640);
        // ==================== 结束：数据库配置原子切换 ====================
    }

    private static function unknown(string $command): int
    {
        fwrite(STDERR, '未知命令：' . $command . PHP_EOL);

        return 1;
    }
}
