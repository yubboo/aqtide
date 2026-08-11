<?php
declare(strict_types=1);

/**
 * AqTide 安装状态与重复安装防护。
 *
 * 设计目标：
 * 1. aq-config.php 是实例配置锁；
 * 2. storage/private/install.lock 是独立安装锁；
 * 3. 任一存在都禁止 Installer 再次执行写操作；
 * 4. install.lock 存在但 aq-config.php 丢失时，进入恢复状态而不是重新安装。
 */

/**
 * 返回安装锁路径。
 */
function aq_install_lock_path(string $root): string
{
    return $root . '/storage/private/install.lock';
}

/**
 * 判断实例配置是否已经生成。
 */
function aq_install_config_exists(string $root): bool
{
    $path = $root . '/aq-config.php';
    return file_exists($path) || is_link($path);
}

/**
 * 判断独立安装锁是否存在。
 */
function aq_install_lock_exists(string $root): bool
{
    $path = aq_install_lock_path($root);
    return file_exists($path) || is_link($path);
}

/**
 * 返回当前安装状态。
 *
 * @return 'installed'|'locked_without_config'|'uninstalled'
 */
function aq_install_state(string $root): string
{
    if (aq_install_config_exists($root)) {
        return 'installed';
    }

    if (aq_install_lock_exists($root)) {
        return 'locked_without_config';
    }

    return 'uninstalled';
}

/**
 * Installer 最前置重复安装保护。
 *
 * 已安装或存在安装锁时直接拒绝，不允许任何 Session、Query 参数或步骤号例外。
 */
function aq_install_assert_installable(string $root): void
{
    if (aq_install_config_exists($root)) {
        throw new RuntimeException('aq-config.php 已存在。AqTide 已配置，Installer 已永久锁定，拒绝重复安装。');
    }

    if (aq_install_lock_exists($root)) {
        throw new RuntimeException('检测到 install.lock。为防止重复安装，Installer 已锁定；如 aq-config.php 丢失，请从备份恢复配置，禁止重新安装覆盖原数据。');
    }
}

/**
 * 预生成安装锁临时文件。
 */
function aq_install_prepare_lock(string $root, string $version, string $installationId): string
{
    $target = aq_install_lock_path($root);
    if (file_exists($target) || is_link($target)) {
        throw new RuntimeException('install.lock 路径已存在，Installer 拒绝重复安装或覆盖。');
    }

    $directory = dirname($target);
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('无法创建安装锁目录，请检查 storage/private 权限。');
    }

    $payload = json_encode([
        'product' => 'AqTide',
        'version' => $version,
        'installation_id' => $installationId,
        'installed_at' => gmdate('c'),
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

    if (!is_string($payload)) {
        throw new RuntimeException('无法生成安装锁内容。');
    }

    $temp = $directory . '/.install.lock.' . bin2hex(random_bytes(8)) . '.tmp';
    if (file_put_contents($temp, $payload . "\n", LOCK_EX) === false) {
        throw new RuntimeException('无法写入安装锁临时文件，请检查 storage/private 权限。');
    }

    @chmod($temp, 0600);

    return $temp;
}


/**
 * 将同目录临时文件以“目标不存在才允许”的方式发布。
 *
 * 优先使用 hard link：目标创建是原子的，而且目标已存在时绝不会覆盖。
 * 如果当前文件系统不支持 hard link，则退回 fopen(x) 的独占创建；
 * 任何一步失败都按“失败关闭”处理，不允许覆盖现有安装状态。
 */
function aq_install_publish_exclusive(string $temp, string $target, int $mode): void
{
    if (!is_file($temp) || dirname($temp) !== dirname($target)) {
        throw new RuntimeException('Installer 发布临时文件无效。');
    }

    if (file_exists($target) || is_link($target)) {
        @unlink($temp);
        throw new RuntimeException(basename($target) . ' 已存在，Installer 拒绝覆盖。');
    }

    // 已完整写好的临时文件通过 hard link 原子发布，天然具备 no-clobber 语义。
    if (@link($temp, $target)) {
        @chmod($target, $mode);
        @unlink($temp);
        return;
    }

    // 如果失败原因是并发请求刚刚创建了目标，立即拒绝，绝不覆盖。
    if (file_exists($target) || is_link($target)) {
        @unlink($temp);
        throw new RuntimeException(basename($target) . ' 已被另一安装请求创建，Installer 已停止。');
    }

    // 少数文件系统不支持 hard link。此时使用 O_EXCL 语义独占创建目标，
    // 仍然保证“目标已存在时绝不覆盖”。写入失败则清理本次创建的目标。
    $input = @fopen($temp, 'rb');
    if ($input === false) {
        throw new RuntimeException('无法读取 Installer 临时文件。');
    }

    $output = @fopen($target, 'x+b');
    if ($output === false) {
        fclose($input);
        @unlink($temp);
        throw new RuntimeException(basename($target) . ' 无法独占创建；可能存在并发安装或目录权限异常。');
    }

    $published = false;
    try {
        $copied = stream_copy_to_stream($input, $output);
        if ($copied === false || !fflush($output)) {
            throw new RuntimeException('Installer 安全发布写入失败。');
        }
        if (function_exists('fsync')) {
            @fsync($output);
        }
        $published = true;
    } finally {
        fclose($input);
        fclose($output);
        if (!$published) {
            @unlink($target);
        }
    }

    @chmod($target, $mode);
    @unlink($temp);
}

/**
 * 原子激活安装锁。
 */
function aq_install_commit_lock(string $root, string $temp): void
{
    $target = aq_install_lock_path($root);
    $directory = dirname($target);

    if (!is_file($temp) || dirname($temp) !== $directory) {
        throw new RuntimeException('安装锁临时文件无效。');
    }

    try {
        aq_install_publish_exclusive($temp, $target, 0600);
    } catch (Throwable $exception) {
        throw new RuntimeException(
            '数据库已初始化，但 install.lock 安全激活失败。Installer 已停止，绝不会覆盖既有安装状态：'
            . $exception->getMessage(),
            0,
            $exception
        );
    }
}


/**
 * 获取全局 Installer 执行锁。
 *
 * install.lock 是“已安装状态锁”；这里的 flock 是“安装事务进行中锁”。
 * 两者职责不同：后者防止两个不同 Session 同时初始化同一站点。
 *
 * @return resource
 */
function aq_install_acquire_execution_lock(string $root)
{
    $directory = $root . '/storage/locks';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('无法创建 Installer 执行锁目录。');
    }

    $path = $directory . '/installer-execution.lock';
    $handle = @fopen($path, 'c+b');
    if ($handle === false) {
        throw new RuntimeException('无法打开 Installer 执行锁。');
    }
    @chmod($path, 0600);

    if (!flock($handle, LOCK_EX | LOCK_NB)) {
        fclose($handle);
        throw new RuntimeException('已有安装事务正在执行，请等待当前安装完成，禁止并发安装。');
    }

    ftruncate($handle, 0);
    fwrite($handle, json_encode([
        'pid' => getmypid(),
        'started_at' => gmdate('c'),
    ], JSON_UNESCAPED_SLASHES) . "\n");
    fflush($handle);

    return $handle;
}

/** @param resource|null $handle */
function aq_install_release_execution_lock($handle): void
{
    if (is_resource($handle)) {
        @flock($handle, LOCK_UN);
        @fclose($handle);
    }
}
