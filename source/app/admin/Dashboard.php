<?php
declare(strict_types=1);

namespace AqTide\App\Admin;

use AqTide\Core\Application;
use AqTide\Modules\User\UserService;
use Throwable;

/**
 * AqTide 管理后台控制台数据。
 *
 * 主要职责：
 * - 聚合后台首页真正需要的运行状态。
 * - 展示 PHP、数据库、缓存、可选扩展与安装目录安全状态。
 * - 不承载论坛、博客等业务模块管理逻辑。
 *
 * 关联文件：
 * - /source/app/admin/Admin.php
 * - /extensions/themes/default/views/admin/index.php
 * - /modules/user/src/UserService.php
 */
final class Dashboard
{
    public function __construct(private readonly Application $app)
    {
    }

    /**
     * @param array{id:int,username:string,email:string,role:string} $administrator
     * @return array<string, mixed>
     */
    public function context(array $administrator): array
    {
        // ==================== 开始：后台运行状态采集 ====================
        $databaseStatus = $this->databaseStatus();
        $cacheStatus = $this->cacheStatus();
        $installPresent = is_dir($this->app->root() . '/install');
        $storageWritable = is_writable($this->app->root() . '/storage');
        $diskFree = @disk_free_space($this->app->root());

        return $this->app->publicContext([
            'area' => 'admin',
            'title' => $this->app->i18n()->text('admin.dashboard.title'),
            'admin' => [
                'authenticated' => true,
                'user' => $administrator,
            ],
            'dashboard' => [
                'user_count' => $this->userCount(),
                'php_version' => PHP_VERSION,
                'database_driver' => strtoupper((string) $this->app->config()->get('database.driver', 'mysql')),
                'database_ok' => $databaseStatus,
                'cache_driver' => strtoupper((string) $this->app->config()->get('cache.driver', 'file')),
                'cache_ok' => $cacheStatus,
                'opcache' => extension_loaded('Zend OPcache') || extension_loaded('opcache'),
                'redis' => extension_loaded('redis'),
                'swoole' => extension_loaded('swoole') ? (string) phpversion('swoole') : '',
                'imagick' => extension_loaded('imagick'),
                'install_present' => $installPresent,
                'storage_writable' => $storageWritable,
                'disk_free' => is_int($diskFree) || is_float($diskFree) ? $this->formatBytes((float) $diskFree) : '—',
            ],
        ]);
        // ==================== 结束：后台运行状态采集 ====================
    }

    private function databaseStatus(): bool
    {
        try {
            return (int) $this->app->database()->connection()->pdo()->query('SELECT 1')->fetchColumn() === 1;
        } catch (Throwable) {
            return false;
        }
    }

    private function cacheStatus(): bool
    {
        $key = 'admin:health:' . bin2hex(random_bytes(8));
        try {
            if (!$this->app->cache()->set($key, 'ok', 15)) {
                return false;
            }
            $ok = $this->app->cache()->get($key) === 'ok';
            $this->app->cache()->delete($key);

            return $ok;
        } catch (Throwable) {
            return false;
        }
    }

    private function userCount(): int
    {
        try {
            $service = $this->app->container()->get(UserService::class);
            return $service instanceof UserService ? $service->countUsers() : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    private function formatBytes(float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = max(0.0, $bytes);
        $unit = 0;
        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return number_format($value, $unit === 0 ? 0 : 1) . ' ' . $units[$unit];
    }
}
