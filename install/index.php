<?php
declare(strict_types=1);

/**
 * AqTide 独立 Installer 入口。
 *
 * Installer 不启动完整 Application，只复用必要的 Autoload、i18n、
 * Database Migration 与安全验证能力，保证首次安装阶段依赖最小化。
 */

$root = dirname(__DIR__);

// ==================== 开始：Installer 最小依赖加载 ====================
require_once $root . '/autoload.php';
require_once __DIR__ . '/include/install.php';
require_once __DIR__ . '/include/state.php';
require_once __DIR__ . '/include/check.php';
require_once __DIR__ . '/include/database.php';
require_once __DIR__ . '/include/config.php';
// ==================== 结束：Installer 最小依赖加载 ====================

aq_install_security_headers();
aq_install_enforce_request_size();

// ==================== 开始：重复安装硬锁 ====================
try {
    aq_install_assert_installable($root);
} catch (RuntimeException $exception) {
    http_response_code(409);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Robots-Tag: noindex, nofollow', true);
    echo $exception->getMessage();
    exit;
}
// ==================== 结束：重复安装硬锁 ====================

// ==================== 开始：请求上下文初始化 ====================
aq_install_session_start();

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? aq_install_web_base());
$requestPath = defined('AQTIDE_INSTALL_HTTP_ROUTE')
    ? (string) constant('AQTIDE_INSTALL_HTTP_ROUTE')
    : (parse_url($requestUri, PHP_URL_PATH) ?: aq_install_web_base());

if ($requestPath === '/install/index.php') {
    $query = parse_url($requestUri, PHP_URL_QUERY);
    header('Location: ' . aq_install_web_base() . (is_string($query) && $query !== '' ? '?' . $query : ''), true, 302);
    exit;
}

$locale = (string) ($_GET['locale'] ?? $_POST['locale'] ?? 'zh-CN');
if (!in_array($locale, ['zh-CN', 'zh-TW', 'en-US'], true)) {
    $locale = 'zh-CN';
}

// ==================== 开始：Installer 语言变量直载 ====================
// 参考 Discuz Installer：语言文件本身直接定义 $clang / $checklang / $dblang。
// 这里在入口作用域一次 require，后续业务与模板直接使用变量，不再经过二次语言加载器。
$installLanguageDirectory = $root . '/source/i18n/' . $locale . '/install';
require $installLanguageDirectory . '/lang_install.php';
require $installLanguageDirectory . '/lang_check.php';
require $installLanguageDirectory . '/lang_database.php';

if (!isset($clang, $checklang, $dblang) || !is_array($clang) || !is_array($checklang) || !is_array($dblang)) {
    throw new RuntimeException('Installer language package invalid.');
}
unset($installLanguageDirectory);
// ==================== 结束：Installer 语言变量直载 ====================

$installed = false;
$step = max(1, min(7, (int) ($_GET['step'] ?? $_POST['step'] ?? 1)));

if ($step === 2) {
    aq_install_license_begin();
}

$error = null;
$success = null;
$checkRefreshRequested = $step === 3 && (string) ($_GET['check_refresh'] ?? '') === '1';
$checkStartedAt = microtime(true);
$checks = aq_install_checks_cached($root, $checkRefreshRequested);
$checkElapsedMs = max(1, (int) round((microtime(true) - $checkStartedAt) * 1000));
$checkSummary = aq_install_check_summary($checks);
$version = aq_install_version($root);
$steps = aq_install_steps($clang);
$token = aq_install_csrf_token();
$licenseElapsed = aq_install_license_elapsed();
$licenseReady = aq_install_license_ready();
// ==================== 结束：请求上下文初始化 ====================

// ==================== 开始：许可正文阅读完成标记 ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'mark_license_read') {
    try {
        aq_install_assert_same_origin_request();
        aq_install_rate_limit('license_read', 8, 60);
        if (!aq_install_verify_csrf($_POST['_token'] ?? null)) {
            throw new RuntimeException('Installer CSRF 校验失败，请刷新页面重试。');
        }

        aq_install_mark_license_read();
        aq_install_json(['ok' => true, 'ready' => true]);
    } catch (Throwable $exception) {
        aq_install_json(['ok' => false, 'ready' => false, 'message' => $exception->getMessage()], 422);
    }
}
// ==================== 结束：许可正文阅读完成标记 ====================

// ==================== 开始：AJAX 数据库真实测试 ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'test_database') {
    try {
        aq_install_assert_same_origin_request();
        aq_install_rate_limit('database_test', 10, 60);
        if (!aq_install_verify_csrf($_POST['_token'] ?? null)) {
            throw new RuntimeException('Installer CSRF 校验失败，请刷新页面重试。');
        }
        if (!aq_install_license_accepted()) {
            throw new RuntimeException('请先阅读并接受安装许可说明。');
        }
        if (!aq_install_checks_passed($checks)) {
            throw new RuntimeException('环境检测仍有必须项未通过，禁止执行数据库探测。');
        }

        $database = aq_install_database_payload($_POST);
        $probe = aq_install_database_probe($database);
        $existingCount = count($probe['existing_tables']);
        $installation = is_array($probe['installation'] ?? null) ? $probe['installation'] : [];
        $detected = ($installation['detected'] ?? false) === true;
        $installedVersion = (string) ($installation['version'] ?? '');
        $canRecover = $detected && $installedVersion !== '' && version_compare($installedVersion, $version, '<=');
        $partialCanReset = ($installation['partial_can_reset'] ?? false) === true;

        if ($existingCount === 0) {
            $message = $dblang['probe_empty'];
        } elseif ($detected) {
            $message = $canRecover
                ? sprintf(
                    $dblang['probe_aqtide_detected'],
                    $installedVersion,
                    $existingCount
                )
                : sprintf(
                    $dblang['probe_aqtide_newer'],
                    $installedVersion,
                    $version,
                    $existingCount
                );
        } elseif ($partialCanReset) {
            $message = $dblang['probe_partial'];
        } else {
            $message = sprintf(
                $dblang['probe_prefix_conflict'],
                $existingCount
            );
        }

        aq_install_json([
            'ok' => true,
            'safe' => $existingCount === 0,
            'message' => $message,
            'details' => [
                'driver' => $probe['driver'],
                'server' => $probe['server'],
                'database' => $probe['database'],
                'charset' => $probe['charset'],
                'collation' => $probe['collation'],
                'existingCount' => $existingCount,
                'installation' => [
                    'detected' => $detected,
                    'partial' => ($installation['partial'] ?? false) === true,
                    'partialCanReset' => $partialCanReset,
                    'version' => $installedVersion,
                    'siteName' => (string) ($installation['site_name'] ?? ''),
                    'canRecover' => $canRecover,
                    'canReinstall' => $detected,
                    'currentVersion' => $version,
                ],
                'redis' => $probe['redis'],
            ],
        ]);
    } catch (Throwable $exception) {
        $context = aq_install_connection_error_context($exception);
        $code = (string) ($context['code'] ?? 'generic');
        $fields = is_array($context['fields'] ?? null) ? $context['fields'] : [];
        $message = $code === 'generic'
            ? $exception->getMessage()
            : $dblang['connection_errors_' . $code] ?? $exception->getMessage();
        $fieldErrors = [];
        foreach ($fields as $field) {
            if (is_string($field) && $field !== '') {
                $fieldErrors[$field] = $message;
            }
        }

        aq_install_json([
            'ok' => false,
            'safe' => false,
            'message' => $message,
            'errorCode' => $code,
            'fieldErrors' => $fieldErrors,
        ], 422);
    }
}
// ==================== 结束：AJAX 数据库真实测试 ====================

// ==================== 开始：安装步骤提交处理 ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        aq_install_assert_same_origin_request();
        if (!aq_install_verify_csrf($_POST['_token'] ?? null)) {
            throw new RuntimeException('Installer CSRF 校验失败，请刷新页面重试。');
        }

        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'save_database_draft') {
            aq_install_rate_limit('database_draft', 30, 120);
            if (!aq_install_license_accepted() || !aq_install_checks_passed($checks)) {
                throw new RuntimeException('Installer prerequisites are not ready.');
                /*
                throw new RuntimeException('璇稿厛瀹屽畾璁稿彲涓庣幆澧冩娴嬶紒');
                */
            }
            $driver = strtolower(trim((string) ($_POST['db_driver'] ?? '')));
            $support = aq_install_database_support();
            if (!in_array($driver, ['mysql', 'mariadb', 'pgsql'], true) || ($support[$driver] ?? false) !== true) {
                throw new RuntimeException('Please select a valid primary database.');
                /*
                throw new RuntimeException('璇峰厛閫夋嫨鏈夋晥鐨勪富鏁版嵁搴撱€?);
                */
            }
            aq_install_remember_database_draft($_POST);
            aq_install_json(['ok' => true]);
        }

        if ($action === 'clear_database_draft') {
            aq_install_rate_limit('database_draft_clear', 30, 120);
            aq_install_clear_database_draft();
            aq_install_json(['ok' => true]);
        }

        if ($action === 'reject_license') {
            aq_install_rate_limit('license_action', 20, 60);
            aq_install_reject_license();
            header('Location: ' . aq_install_url(1, $locale), true, 303);
            exit;
        }

        if ($action === 'accept_license') {
            aq_install_rate_limit('license_action', 20, 60);
            aq_install_accept_license(
                $_POST['agreement_confirm'] ?? null,
                $clang['license_error_reading'],
                $clang['license_error_confirm']
            );
            header('Location: ' . aq_install_url(3, $locale), true, 303);
            exit;
        }

        if ($action === 'save_database') {
            aq_install_rate_limit('database_save', 10, 120);
            if (!aq_install_license_accepted() || !aq_install_checks_passed($checks)) {
                throw new RuntimeException('许可或环境检测尚未完成，不能保存数据库配置。');
            }

            $database = aq_install_database_payload($_POST);
            $probe = aq_install_database_probe($database);
            $mode = strtolower(trim((string) ($_POST['install_mode'] ?? 'fresh')));
            $installation = is_array($probe['installation'] ?? null) ? $probe['installation'] : [];
            $detected = ($installation['detected'] ?? false) === true;
            $partialCanReset = ($installation['partial_can_reset'] ?? false) === true;

            if ($mode === 'fresh') {
                if ($probe['existing_tables'] !== []) {
                    throw new RuntimeException('当前表前缀已经存在数据。请使用空数据库/新表前缀，或先测试连接后选择“升级/恢复”或“重新安装”。');
                }
                aq_install_remember_database($_POST);
                aq_install_set_database_mode('fresh');
                header('Location: ' . aq_install_url(5, $locale), true, 303);
                exit;
            }

            if ($mode === 'recover') {
                if (!$detected) {
                    throw new RuntimeException('当前同前缀数据未识别为 AqTide 安装，禁止执行升级/恢复。');
                }
                $installedVersion = (string) ($installation['version'] ?? '');
                if ($installedVersion === '' || version_compare($installedVersion, $version, '>')) {
                    throw new RuntimeException('现有数据库版本高于当前程序版本，禁止降级恢复。');
                }
                aq_install_remember_database($_POST);
                aq_install_set_database_mode('recover', $installation);
                aq_install_mark_existing_site_ready();
                header('Location: ' . aq_install_url(6, $locale), true, 303);
                exit;
            }

            if ($mode === 'reinstall') {
                if (!$detected && !$partialCanReset) {
                    throw new RuntimeException('当前同前缀数据未识别为 AqTide 安装，拒绝执行重新安装清空。');
                }
                if (!is_string($_POST['reinstall_confirm'] ?? null) || !hash_equals('1', (string) $_POST['reinstall_confirm'])) {
                    throw new RuntimeException('重新安装会清空现有 AqTide 同前缀数据，请先完成明确确认。');
                }
                aq_install_remember_database($_POST);
                aq_install_set_database_mode('reinstall', $installation);
                header('Location: ' . aq_install_url(5, $locale), true, 303);
                exit;
            }

            throw new RuntimeException('未知的数据库处理模式。');
        }

        if ($action === 'save_site') {
            aq_install_rate_limit('site_save', 10, 120);
            if (!aq_install_database_ready()) {
                throw new RuntimeException('请先完成数据库连接配置。');
            }

            aq_install_site_payload($_POST, true);
            aq_install_remember_site($_POST);
            header('Location: ' . aq_install_url(6, $locale), true, 303);
            exit;
        }

        if ($action === 'confirm_install') {
            aq_install_rate_limit('review_confirm', 8, 120);
            $databaseMode = aq_install_database_mode();
            if (!aq_install_database_ready() || ($databaseMode !== 'recover' && !aq_install_site_ready())) {
                throw new RuntimeException('安装信息尚未填写完整。');
            }

            // 二次确认只负责解锁“正式安装”阶段，不进行任何数据库写入。
            aq_install_mark_review_confirmed();
            header('Location: ' . aq_install_url(7, $locale), true, 303);
            exit;
        }

        if ($action === 'install') {
            $executionLock = null;
            $lockCommitted = false;
            $tempConfig = null;
            $tempLock = null;
            $transactionToken = strtolower(trim((string) ($_POST['transaction_token'] ?? '')));
            $lastPercent = 1;
            $transactionFinished = false;

            try {
                if ($requestPath !== '/install/setup') {
                    throw new RuntimeException('非法安装提交：最终安装必须通过 /install/setup。');
                }
                if (!aq_install_review_confirmed()) {
                    throw new RuntimeException('请先在配置确认页完成二次确认。');
                }
                if (!aq_install_verify_transaction_token($transactionToken)) {
                    throw new RuntimeException('正式安装事务令牌无效，请返回复核页重新确认。');
                }

                aq_install_rate_limit('final_install', 3, 600);

                // 所有依赖 Session 的状态在释放 Session 锁前一次性读取并验证。
                if (!aq_install_license_accepted()) {
                    throw new RuntimeException('请先阅读并接受安装许可说明。');
                }
                if (!aq_install_checks_passed($checks)) {
                    throw new RuntimeException('环境检测仍有必须项未通过，不能开始安装。');
                }
                $database = aq_install_database_payload(aq_install_database_session_source());
                $databaseMode = aq_install_database_mode();
                $existingSession = aq_install_existing_installation();
                $site = $databaseMode === 'recover'
                    ? null
                    : aq_install_site_payload(aq_install_site_session_source());

                $startMessage = $dblang['install_stage_steps_start'];
                $activitySequence = 1;
                $activity = [[
                    'sequence' => $activitySequence,
                    'percent' => 1,
                    'message' => $startMessage,
                    'kind' => 'start',
                    'status' => 'success',
                ]];
                aq_install_progress_prune($root);
                aq_install_progress_write($root, $transactionToken, [
                    'type' => 'progress',
                    'ok' => true,
                    'percent' => 1,
                    'stage' => 'starting',
                    'message' => $startMessage,
                    'tasks' => $activity,
                ]);

                // 正式安装可能持续数秒到数分钟。这里主动释放 PHP Session 文件锁，
                // 让 /install/progress 能在同一浏览器 Session 下并行轮询真实进度。
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }

                if (function_exists('ignore_user_abort')) {
                    ignore_user_abort(true);
                }
                if (function_exists('set_time_limit')) {
                    @set_time_limit(300);
                }

                // 如果 PHP 在数据库事务中发生不可捕获的致命错误，轮询端也必须得到明确失败态，
                // 不能永远停留在最后一个百分比。
                register_shutdown_function(static function () use (
                    &$transactionFinished,
                    &$lastPercent,
                    &$activity,
                    $root,
                    $transactionToken
                ): void {
                    if ($transactionFinished) {
                        return;
                    }
                    $error = error_get_last();
                    if (!is_array($error) || !in_array((int) ($error['type'] ?? 0), [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                        return;
                    }
                    aq_install_progress_write_safe($root, $transactionToken, [
                        'type' => 'error',
                        'ok' => false,
                        'percent' => max(1, $lastPercent),
                        'stage' => 'error',
                        'message' => 'PHP 在正式安装事务中发生致命错误，请查看服务器 PHP 错误日志。',
                        'tasks' => $activity,
                    ]);
                });

                $emit = static function (
                    int $percent,
                    string $message,
                    string $stage = 'running',
                    array $meta = []
                ) use (
                    $root,
                    $transactionToken,
                    &$lastPercent,
                    &$activity,
                    &$activitySequence
                ): void {
                    $lastPercent = max($lastPercent, max(1, min(100, $percent)));
                    $activitySequence++;
                    $item = [
                        'sequence' => $activitySequence,
                        'percent' => $lastPercent,
                        'message' => $message,
                        'kind' => (string) ($meta['kind'] ?? $stage),
                        'status' => (string) ($meta['status'] ?? 'success'),
                    ];
                    if (isset($meta['tables']) && is_array($meta['tables']) && $meta['tables'] !== []) {
                        $item['tables'] = array_values(array_map('strval', $meta['tables']));
                    }
                    if (isset($meta['table']) && is_string($meta['table']) && $meta['table'] !== '') {
                        $item['table'] = $meta['table'];
                    }
                    if (isset($meta['detail']) && is_string($meta['detail']) && $meta['detail'] !== '') {
                        $item['detail'] = $meta['detail'];
                    }
                    $activity[] = $item;
                    if (count($activity) > 240) {
                        $activity = array_slice($activity, -240);
                    }

                    aq_install_progress_write_safe($root, $transactionToken, [
                        'type' => $stage === 'complete' ? 'complete' : 'progress',
                        'ok' => true,
                        'percent' => $lastPercent,
                        'stage' => $stage,
                        'message' => $message,
                        'tasks' => $activity,
                    ]);
                };

                $executionLock = aq_install_acquire_execution_lock($root);
                $emit(5, $dblang['install_stage_steps_lock']);

                aq_install_assert_installable($root);
                $emit(10, $dblang['install_stage_steps_security']);
                $emit(15, $dblang['install_stage_steps_payload']);

                // 正式写入前最后一次真实复验目标数据源，不能信任前面步骤的旧结果。
                $emit(20, $dblang['install_stage_steps_probe']);
                $probe = aq_install_database_probe($database);
                $existingNow = is_array($probe['installation'] ?? null) ? $probe['installation'] : [];

                if ($databaseMode === 'fresh') {
                    if ($probe['existing_tables'] !== []) {
                        throw new RuntimeException('正式安装前检测到同前缀数据表，Installer 已停止，未执行覆盖。');
                    }
                } else {
                    $existingNowCanReset = $databaseMode === 'reinstall'
                        && ($existingNow['partial_can_reset'] ?? false) === true;
                    if (($existingNow['detected'] ?? false) !== true && !$existingNowCanReset) {
                        throw new RuntimeException('正式事务前未能重新识别既有 AqTide 数据，操作已停止。');
                    }
                    // 部分安装没有有效 installation_id；用户已明确选择重新安装时，
                    // 允许进入清理流程。完整既有站点仍必须通过身份一致性复核。
                    if (!$existingNowCanReset) {
                        $expectedId = (string) ($existingSession['installation_id'] ?? '');
                        $actualId = (string) ($existingNow['installation_id'] ?? '');
                        if ($expectedId === '' || $actualId === '' || !hash_equals($expectedId, $actualId)) {
                            throw new RuntimeException('既有站点 installation_id 在确认后发生变化，Installer 已停止。');
                        }
                    }
                }
                $emit(28, $dblang['install_stage_steps_database_ready']);

                $installationId = $databaseMode === 'recover'
                    ? (string) ($existingNow['installation_id'] ?? '')
                    : bin2hex(random_bytes(16));
                $targetSiteUrl = $databaseMode === 'recover'
                    ? ((string) ($existingNow['site_url'] ?? '') ?: aq_install_detect_site_url())
                    : (string) ($site['site_url'] ?? '');
                $targetLocale = $databaseMode === 'recover'
                    ? (in_array((string) ($existingNow['locale'] ?? ''), ['zh-CN', 'zh-TW', 'en-US'], true)
                        ? (string) $existingNow['locale']
                        : $locale)
                    : $locale;

                $tempConfig = aq_install_prepare_config($root, $database, $targetSiteUrl, $targetLocale, $installationId);
                $tempLock = aq_install_prepare_lock($root, $version, $installationId);
                $emit(35, $dblang['install_stage_steps_prepare']);

                $databaseProgress = static function (string $stage, array $meta) use ($emit, $dblang): void {
                    if ($stage === 'database_connected') {
                        $emit(42, $dblang['install_stage_steps_connect'], 'running', ['kind' => 'database']);
                        return;
                    }
                    if ($stage === 'redis_verified') {
                        $emit(46, $dblang['install_stage_steps_redis'], 'running', ['kind' => 'redis']);
                        return;
                    }
                    if ($stage === 'database_empty') {
                        $emit(50, $dblang['install_stage_steps_empty'], 'running', ['kind' => 'database']);
                        return;
                    }
                    if ($stage === 'existing_verified') {
                        $detail = sprintf(
                            $dblang['install_stage_steps_existing_verified_detail'],
                            (string) ($meta['version'] ?? ''),
                            (int) ($meta['table_count'] ?? 0)
                        );
                        $emit(50, $dblang['install_stage_steps_existing_verified'], 'running', [
                            'kind' => 'recover',
                            'detail' => $detail,
                        ]);
                        return;
                    }
                    if ($stage === 'table_created') {
                        $migrationCurrent = max(1, (int) ($meta['migration_current'] ?? 1));
                        $migrationTotal = max($migrationCurrent, (int) ($meta['migration_total'] ?? $migrationCurrent));
                        $tableCurrent = max(1, (int) ($meta['table_current'] ?? 1));
                        $tableTotal = max($tableCurrent, (int) ($meta['table_total'] ?? $tableCurrent));
                        $migrationFraction = ($migrationCurrent - 1) + min(.92, $tableCurrent / ($tableTotal + 1));
                        $percent = 50 + (int) floor(30 * ($migrationFraction / $migrationTotal));
                        $table = (string) ($meta['table'] ?? '');
                        $message = sprintf(
                            $dblang['install_stage_steps_table_created'],
                            $table
                        );
                        $emit($percent, $message, 'running', [
                            'kind' => 'table',
                            'status' => 'success',
                            'table' => $table,
                            'detail' => (string) ($meta['scope'] ?? '') . ' · ' . (string) ($meta['version'] ?? ''),
                        ]);
                        return;
                    }
                    if ($stage === 'migration') {
                        $current = max(1, (int) ($meta['current'] ?? 1));
                        $total = max($current, (int) ($meta['total'] ?? $current));
                        $percent = 50 + (int) floor(30 * ($current / $total));
                        $message = $dblang['install_stage_steps_migration']
                            . ' ' . $current . '/' . $total;
                        $emit($percent, $message, 'running', [
                            'kind' => 'migration',
                            'detail' => (string) ($meta['scope'] ?? '') . ' · ' . (string) ($meta['version'] ?? ''),
                        ]);
                        return;
                    }
                    if ($stage === 'settings_started') {
                        $emit(81, $dblang['install_stage_steps_settings'], 'running', ['kind' => 'settings']);
                        return;
                    }
                    if ($stage === 'settings_written') {
                        $emit(85, $dblang['install_stage_steps_settings_done'], 'running', ['kind' => 'settings']);
                        return;
                    }
                    if ($stage === 'administrator_written') {
                        $emit(89, $dblang['install_stage_steps_admin'], 'running', ['kind' => 'admin']);
                        return;
                    }
                    if ($stage === 'database_initialized') {
                        $emit(91, $dblang['install_stage_steps_database_done'], 'running', ['kind' => 'database']);
                        return;
                    }
                    if ($stage === 'database_recovered') {
                        $emit(91, $dblang['install_stage_steps_recover_done'], 'running', ['kind' => 'recover']);
                    }
                };

                if ($databaseMode === 'recover') {
                    aq_install_database_recover($root, $database, $version, $databaseProgress);
                } else {
                    if ($databaseMode === 'reinstall') {
                        $removedTables = aq_install_database_reset_existing($database);
                        $emit(40, sprintf(
                            $dblang['install_stage_steps_reinstall_cleared'],
                            count($removedTables)
                        ), 'running', [
                            'kind' => 'reinstall',
                            'tables' => array_slice($removedTables, 0, 8),
                        ]);
                    }

                    aq_install_database_initialize(
                        $root,
                        $database,
                        (string) ($site['site_name'] ?? ''),
                        (string) ($site['site_url'] ?? ''),
                        $locale,
                        (string) ($site['admin_user'] ?? ''),
                        (string) ($site['admin_email'] ?? ''),
                        (string) ($site['admin_password'] ?? ''),
                        $installationId,
                        $version,
                        $databaseProgress
                    );
                }

                aq_install_commit_lock($root, $tempLock);
                $lockCommitted = true;
                $emit(95, $dblang['install_stage_steps_install_lock']);

                aq_install_commit_config($root, $tempConfig);
                $emit(98, $dblang['install_stage_steps_config']);

                // Session 锁早已释放，此时响应头尚未发送，可以安全恢复当前 Session 并擦除敏感配置。
                aq_install_mark_completed($installationId, $transactionToken);
                $csrf = aq_install_csrf_token();

                $lastPercent = 100;
                $activitySequence++;
                $activity[] = [
                    'sequence' => $activitySequence,
                    'percent' => 100,
                    'message' => $dblang['install_stage_steps_complete'],
                    'kind' => 'complete',
                    'status' => 'success',
                ];
                if (count($activity) > 240) {
                    $activity = array_slice($activity, -240);
                }
                aq_install_progress_write_safe($root, $transactionToken, [
                    'type' => 'complete',
                    'ok' => true,
                    'percent' => 100,
                    'stage' => 'complete',
                    'message' => $dblang['install_stage_steps_complete'],
                    'tasks' => $activity,
                    'home' => '/',
                    'admin' => aq_install_admin_url($root),
                    'cleanup' => '/install/cleanup',
                    'csrf' => $csrf,
                ]);
                $transactionFinished = true;
                aq_install_release_execution_lock($executionLock);

                aq_install_json([
                    'ok' => true,
                    'percent' => 100,
                    'message' => $dblang['install_stage_steps_complete'],
                    'tasks' => $activity,
                    'home' => '/',
                    'admin' => aq_install_admin_url($root),
                    'cleanup' => '/install/cleanup',
                    'csrf' => $csrf,
                ]);
            } catch (Throwable $exception) {
                if (!$lockCommitted) {
                    if (is_string($tempLock)) {
                        @unlink($tempLock);
                    }
                    if (is_string($tempConfig)) {
                        @unlink($tempConfig);
                    }
                }

                aq_install_release_execution_lock($executionLock);
                $publicMessage = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : '安装事务遇到服务器错误，已停止写入。请查看服务器 PHP 错误日志。';
                if ($transactionToken !== '' && strlen($transactionToken) === 48 && ctype_xdigit($transactionToken)) {
                    aq_install_progress_write_safe($root, $transactionToken, [
                        'type' => 'error',
                        'ok' => false,
                        'percent' => max(1, $lastPercent),
                        'stage' => 'error',
                        'message' => $publicMessage,
                        'tasks' => isset($activity) && is_array($activity) ? $activity : [],
                    ]);
                }
                $transactionFinished = true;
                aq_install_json(['ok' => false, 'message' => $publicMessage], 422);
            }
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
        $action = (string) ($_POST['action'] ?? '');
        $step = match ($action) {
            'save_database' => 4,
            'save_database_draft', 'clear_database_draft' => 4,
            'save_site' => 5,
            'confirm_install' => 6,
            'install' => 7,
            default => 2,
        };
        if ($step === 2) {
            aq_install_license_begin();
            $licenseElapsed = aq_install_license_elapsed();
            $licenseReady = aq_install_license_ready();
        }
    }
}
// ==================== 结束：安装步骤提交处理 ====================

// ==================== 开始：步骤访问保护 ====================
if ($step >= 3 && !aq_install_license_accepted()) {
    $step = 2;
    aq_install_license_begin();
    $licenseElapsed = aq_install_license_elapsed();
    $licenseReady = aq_install_license_ready();
    $error ??= '请先阅读并接受安装许可说明。';
}

if ($step >= 4 && !aq_install_checks_passed($checks)) {
    $step = 3;
    $error ??= '环境检测仍有必须项未通过，请修复后重新检测。';
}

if ($step >= 5 && !aq_install_database_ready()) {
    $step = 4;
    $error ??= '请先完成数据库连接配置。';
}

if ($step >= 6 && aq_install_database_mode() !== 'recover' && !aq_install_site_ready()) {
    $step = 5;
    $error ??= '请先填写站点与管理员信息。';
}

// 恢复/升级模式不创建新管理员，数据库确认后直接进入复核页。
if ($step === 5 && aq_install_database_mode() === 'recover' && aq_install_database_ready()) {
    $step = 6;
}

if ($step >= 7 && !aq_install_review_confirmed()) {
    $step = 6;
    $error ??= '请先核对安装信息并完成二次确认。';
}
// ==================== 结束：步骤访问保护 ====================

require __DIR__ . '/template/page.php';
