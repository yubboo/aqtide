<?php
declare(strict_types=1);

namespace AqTide\App\Admin;

use AqTide\Core\Application;
use AqTide\Modules\User\UserService;
use Throwable;

/**
 * 后台 Dashboard 的运行状态聚合器。
 *
 * 主要职责：
 * - 聚合用户数、数据库、缓存、运行时与存储的真实状态。
 * - 同时为历史模板上下文和 Vue Dashboard API 提供同一份数据。
 *
 * 关联文件：
 * - /source/app/admin/Admin.php
 * - /modules/user/src/UserService.php
 * - /source/app/admin/views/app.php
 */
final class Dashboard
{
    public function __construct(private readonly Application $app)
    {
    }

    /**
     * 保留给旧模板使用的上下文，SPA API 直接使用 data()。
     *
     * @param array{id:int,username:string,email:string,role:string} $administrator
     * @return array<string, mixed>
     */
    public function context(array $administrator): array
    {
        return $this->app->publicContext([
            'area' => 'admin',
            'title' => $this->app->i18n()->text('admin.dashboard.title'),
            'admin' => [
                'authenticated' => true,
                'user' => $administrator,
            ],
            'dashboard' => $this->data(),
        ]);
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function data(): array
    {
        $databaseStatus = $this->databaseStatus();
        $cacheStatus = $this->cacheStatus();
        $installPresent = is_dir($this->app->root() . '/install');
        $storageWritable = is_writable($this->app->root() . '/storage');
        $diskFree = @disk_free_space($this->app->root());

        return [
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
        ];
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
