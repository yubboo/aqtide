<?php
declare(strict_types=1);

/**
 * AqTide 0.1.45 正式安装真实进度与平滑补间回归检查。
 */

$root = dirname(__DIR__);
require_once $root . '/install/include/install.php';

$template = (string) file_get_contents($root . '/install/template/page.php');
$css = (string) file_get_contents($root . '/install/static/install.css');
$js = (string) file_get_contents($root . '/install/static/install.js');
$index = (string) file_get_contents($root . '/install/index.php');
$public = (string) file_get_contents($root . '/public/index.php');
$progressEndpoint = (string) file_get_contents($root . '/install/progress.php');
$database = (string) file_get_contents($root . '/install/include/database.php');
$migration = (string) file_get_contents($root . '/source/core/database/Migration.php');
$errors = [];

foreach (['aria-valuemin="1"', 'aria-valuemax="100"', 'aria-valuenow="1"', 'data-transaction-percent', 'transaction-progress__percent', 'transaction-progress__cheer', 'transaction-progress__thumb', 'data-transaction-table-badge', 'data-transaction-table-name'] as $needle) {
    if (!str_contains($template, $needle)) {
        $errors[] = '正式安装进度模板缺少：' . $needle;
    }
}
if (!str_contains($template, 'name="transaction_token"') || !str_contains($template, "'installProgressUrl' => '/install/progress'")) {
    $errors[] = '正式安装表单/Runtime 缺少 Session 绑定事务令牌或独立进度入口。';
}

foreach (['--aq-transaction-progress: 1%', 'width: max(0px, calc(var(--aq-transaction-progress) - 4px))', 'left: clamp(10px, var(--aq-transaction-progress), calc(100% - 10px))'] as $needle) {
    if (!str_contains($css, $needle)) {
        $errors[] = '正式安装进度条不是从左向右按真实百分比裁切：' . $needle;
    }
}

foreach (['aq_install_transaction_token', 'aq_install_progress_write', 'aq_install_progress_read', 'aq_install_progress_write_safe'] as $needle) {
    if (!str_contains((string) file_get_contents($root . '/install/include/install.php'), $needle)) {
        $errors[] = '服务端缺少私有进度轮询能力：' . $needle;
    }
}
if (!str_contains($public, "if (\$path === '/install/progress')") || !str_contains($progressEndpoint, 'HTTP_X_AQTIDE_INSTALL_TRANSACTION')) {
    $errors[] = 'public 入口没有安全代理 progress.php，或事务令牌被放进 URL 查询参数。';
}

foreach (['$emit(5,', '$emit(20,', '$emit(35,', '$emit(95,', '$emit(98,'] as $needle) {
    if (!str_contains($index, $needle)) {
        $errors[] = '正式安装缺少真实任务进度节点：' . $needle;
    }
}
if (!str_contains($index, 'session_write_close()') || !str_contains($index, 'ignore_user_abort(true)')) {
    $errors[] = '正式安装没有在重任务前释放 Session 锁或缺少客户端断线继续执行保护。';
}
if (!str_contains($index, 'register_shutdown_function') || !str_contains($index, 'aq_install_progress_write_safe')) {
    $errors[] = '正式安装缺少致命错误进度兜底，可能再次永久卡住。';
}

if (!str_contains($index, 'static function (string $stage, array $meta) use ($emit, $dblang)')
    || !str_contains($index, '$publicMessage = $exception instanceof RuntimeException')
    || !str_contains($index, "'message' => \$publicMessage")) {
    $errors[] = '正式安装事务缺少数据库进度回调语言包捕获或安全错误提示，可能再次在 40% 停止并泄露 PHP 内部路径。';
}

if (!str_contains($database, '?callable $progress = null')
    || !str_contains($database, "\$progress('migration'")
    || !str_contains($migration, '?callable $progress = null')) {
    $errors[] = '数据库初始化/Migration 没有真实任务回调，百分比可能退化为前端假进度。';
}
if (!str_contains($database, "\$progress('table_created'")
    || !str_contains($migration, '?callable $tableProgress = null')
    || !str_contains($migration, '$tablesAfter = $adapter->tables($pdo, $prefix)')
    || !str_contains($migration, '$newTables = array_values(array_diff($tablesAfter, $tablesBefore))')) {
    $errors[] = '单表事件必须在 SQL 成功后通过数据库元数据差异确认真实新表，禁止按声明假报成功。';
}
if (!str_contains($index, "if (\$stage === 'table_created')")
    || !str_contains($index, "'kind' => 'table'")
    || !str_contains($index, "'sequence' => \$activitySequence")) {
    $errors[] = '正式安装没有把真实单表成功转成有序服务器任务。';
}

foreach (['fetchInstallProgress', 'X-AqTide-Install-Transaction', 'setTransactionProgress', 'applyPolledInstallState', 'applyInstallProgress(topProgress, 100, completionMessage, true)', 'requestAnimationFrame', 'speedPerSecond', 'transactionTarget', 'transactionTaskQueue', 'drainTransactionTaskQueue', 'showTransactionTableBadge', '600', '300000'] as $needle) {
    if (!str_contains($js, $needle)) {
        $errors[] = '浏览器缺少独立轮询进度或超时保护：' . $needle;
    }
}
if (str_contains($js, 'response.body.getReader()') || str_contains($js, 'TextDecoder(') || str_contains($index, 'application/x-ndjson')) {
    $errors[] = '0.1.29 禁止继续依赖 OpenResty/FastCGI NDJSON 流式刷新。';
}
if (!str_contains($js, 'Math.max(current, value)')
    || !str_contains($js, '动画只能补间到最近一个真实任务节点，绝不越过服务端目标')) {
    $errors[] = '正式安装百分比必须只接受服务端单调向前的任务节点，平滑动画不得自行超前。';
}
if (!str_contains($js, '真实事件回放')
    || !str_contains($js, 'activityStillReplaying')
    || !str_contains($js, 'navigation.transactionTaskQueue.length > 0')
    || !str_contains($js, "String(task.kind || '') === 'table' ? 180 : 95")) {
    $errors[] = '浏览器必须按服务器 sequence 逐条回放真实任务，并等待任务队列显示完再进入完成页。';
}
if (!str_contains($css, '.transaction-progress__table-badge')
    || !str_contains($css, '.transaction-progress.has-table-success .transaction-progress__thumb')
    || !str_contains($css, 'max-height: 235px')) {
    $errors[] = '正式安装缺少单表成功浮标、进度手柄成功反馈或完整活动视窗。';
}

if (!str_contains($css, '.transaction-progress-panel')
    || !str_contains($css, '.transaction-progress__percent')
    || !str_contains($css, '.transaction-progress__cheer')) {
    $errors[] = '正式安装缺少“百分比居中 → 进度条 → 安装提示居中”的响应式布局。';
}

// ==================== 开始：进度文件原子读写功能测试 ====================
$tempRoot = sys_get_temp_dir() . '/aqtide-progress-' . bin2hex(random_bytes(6));
mkdir($tempRoot . '/storage/temp', 0775, true);
$token = bin2hex(random_bytes(24));
try {
    aq_install_progress_write($tempRoot, $token, [
        'type' => 'progress',
        'ok' => true,
        'percent' => 35,
        'message' => 'test',
    ]);
    $state = aq_install_progress_read($tempRoot, $token);
    if (!is_array($state) || (int) ($state['percent'] ?? 0) !== 35 || ($state['message'] ?? '') !== 'test') {
        $errors[] = '私有安装进度文件无法原子写入/读取。';
    }
} finally {
    $dir = $tempRoot . '/storage/temp/installer-progress';
    foreach (glob($dir . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($dir);
    @rmdir($tempRoot . '/storage/temp');
    @rmdir($tempRoot . '/storage');
    @rmdir($tempRoot);
}
// ==================== 结束：进度文件原子读写功能测试 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 正式安装 1%-100% 独立轮询真实任务进度检查通过。\n");
