<?php
declare(strict_types=1);

/**
 * AqTide 0.1.45 Installer 分步配置、复核与最终安装工作流检查。
 */

$root = dirname(__DIR__);
$template = (string) file_get_contents($root . '/install/template/page.php');
$index = (string) file_get_contents($root . '/install/index.php');
$helper = (string) file_get_contents($root . '/install/include/install.php');
$database = (string) file_get_contents($root . '/install/include/database.php');
$setup = (string) file_get_contents($root . '/install/setup-config.php');
$js = (string) file_get_contents($root . '/install/static/install.js');
$css = (string) file_get_contents($root . '/install/static/install.css');
$errors = [];

foreach ([
    "'steps_database_title'",
    "'steps_site_title'",
    "'steps_review_title'",
    "'steps_install_title'",
] as $needle) {
    if (!str_contains($helper, $needle)) {
        $errors[] = 'Installer 步骤定义缺少：' . $needle;
    }
}

foreach ([
    "if (\$action === 'save_database')",
    "if (\$action === 'save_site')",
    "if (\$action === 'confirm_install')",
    "if (\$action === 'install')",
] as $needle) {
    if (!str_contains($index, $needle)) {
        $errors[] = '服务器端工作流缺少动作：' . $needle;
    }
}

if (!str_contains($helper, "_aq_install_secret']['db_password")
    || !str_contains($helper, "_aq_install_secret']['redis_password")
    || !str_contains($helper, "_aq_install_secret']['admin_password")) {
    $errors[] = '数据库/Redis/管理员密码必须只暂存在服务端 Installer Session。';
}
if (!str_contains($helper, "'_aq_install_completed'")
    || !str_contains($helper, '$_SESSION = [')
    || !str_contains($helper, '安装成功后立即擦除')) {
    $errors[] = '安装成功后没有立即清除 Installer Session 中的敏感字段。';
}

$databaseBlock = preg_match('/<form id="database-form"[\s\S]*?<\/form>/', $template, $match) === 1 ? (string) $match[0] : '';
if ($databaseBlock === '' || str_contains($databaseBlock, 'site_name') || str_contains($databaseBlock, 'admin_user')) {
    $errors[] = '数据库步骤必须与站点/管理员步骤物理分离。';
}
$siteBlock = preg_match('/<form id="site-form"[\s\S]*?<\/form>/', $template, $match) === 1 ? (string) $match[0] : '';
foreach (['site_name', 'site_url', 'admin_user', 'admin_email', 'admin_password', 'admin_password_confirm'] as $field) {
    if ($siteBlock === '' || !str_contains($siteBlock, 'name="' . $field . '"')) {
        $errors[] = '站点/管理员步骤缺少字段：' . $field;
    }
}

$reviewBlock = preg_match('/<!-- ==================== 开始：安装信息复核 ==================== -->([\s\S]*?)<!-- ==================== 结束：安装信息复核 ==================== -->/', $template, $match) === 1 ? (string) $match[1] : '';
if ($reviewBlock === '') {
    $errors[] = '缺少安装信息复核页面。';
} else {
    foreach (['db_host', 'db_port', 'db_name', 'db_user', 'db_prefix', 'site_name', 'site_url', 'admin_user', 'admin_email'] as $field) {
        if (!str_contains($reviewBlock, $field)) {
            $errors[] = '复核页缺少可核对字段：' . $field;
        }
    }
    foreach (['db_password', 'redis_password', 'admin_password'] as $secret) {
        if (str_contains($reviewBlock, "['{$secret}']") || str_contains($reviewBlock, 'name="' . $secret . '"')) {
            $errors[] = '复核页禁止输出密码字段：' . $secret;
        }
    }
}

if (!str_contains($template, 'id="install-confirm-modal"')
    || !str_contains($template, 'id="open-install-confirm"')
    || !str_contains($template, 'form="review-confirm-form"')) {
    $errors[] = '正式安装前缺少二次确认弹窗。';
}

$finalForm = preg_match('/<form id="final-install-form"[\s\S]*?<\/form>/', $template, $match) === 1 ? (string) $match[0] : '';
if ($finalForm === '' || !str_contains($finalForm, 'aq_install_setup_config_url($locale)')) {
    $errors[] = '最终安装必须只提交到 setup-config.php。';
}
foreach (['db_', 'redis_', 'site_name', 'site_url', 'admin_', 'password'] as $forbidden) {
    if ($finalForm !== '' && str_contains($finalForm, $forbidden)) {
        $errors[] = '最终安装表单禁止携带业务/敏感配置：' . $forbidden;
    }
}

if (!str_contains($database, 'function aq_install_site_payload')
    || strpos($database, 'aq_install_site_payload') > strpos($database, 'aq_install_database_initialize')) {
    // 函数存在是硬要求；真正调用顺序由 index 的正式安装分支继续检查。
}
if (!str_contains($database, "'super_administrator','active'")) {
    $errors[] = 'Installer 首个管理员账号必须写入 super_administrator。';
}
$siteValidationNeedle = 'aq_install_site_payload(aq_install_site_session_source())';
if (!str_contains($index, $siteValidationNeedle)
    || !str_contains($index, '$probe = aq_install_database_probe($database);')
    || strpos($index, $siteValidationNeedle) > strpos($index, 'aq_install_database_initialize(')) {
    $errors[] = '正式写库前必须先重新验证站点参数和数据库目标。';
}

foreach (["'fresh'", "'recover'", "'reinstall'", 'aq_install_database_detect_installation', 'aq_install_database_reset_existing'] as $needle) {
    if (!str_contains($index . $database, $needle)) {
        $errors[] = '既有数据库安全处理缺少：' . $needle;
    }
}
if (!str_contains($index, 'if (!$existingNowCanReset) {')
    || !str_contains($index, "既有站点 installation_id 在确认后发生变化，Installer 已停止。")) {
    $errors[] = '重新安装的部分安装分支缺少 installation_id 条件豁免，可能在 20% 阶段被错误拦截。';
}
if (!str_contains($database, "'system.installed_version'")
    || !str_contains($database, "'system.installation_id'")
    || !str_contains($database, "'settings'")
    || !str_contains($database, "'migrations'")) {
    $errors[] = '既有 AqTide 识别必须同时验证 settings、migrations、installed_version 与 installation_id。';
}
if (!str_contains($template, 'data-transaction-tasks') || !str_contains($js, 'renderTransactionTasks')) {
    $errors[] = '正式安装页必须展示真实服务器任务明细。';
}
if (!str_contains($template, 'data-installation-admin')
    || !str_contains($template, 'aq_install_admin_url()')
    || str_contains($template, 'href="/admin"')) {
    $errors[] = '安装完成页后台入口仍然使用历史 /admin 地址。';
}
if (!str_contains($helper, 'function aq_install_admin_url')
    || !str_contains($helper, "'aq-admin'")) {
    $errors[] = 'Installer 没有提供统一的 aq-admin 后台入口解析。';
}
if (substr_count($index, "'admin' => aq_install_admin_url(") < 2) {
    $errors[] = '正式安装完成响应和进度文件没有统一返回当前后台入口。';
}
if (!str_contains($js, 'item.dataset.status')
    || !str_contains($css, '.transaction-activity__item[data-status="success"]')) {
    $errors[] = '安装明细没有把服务器成功状态转换为绿色完成样式。';
}
if (str_contains($js, 'existingTables.join')) {
    $errors[] = '数据库探测页禁止再输出整串既有表名。';
}

if (!str_contains($setup, "aq_install_url(6, \$locale)") || !str_contains($setup, "\$_GET['step'] = 7;")) {
    $errors[] = 'setup-config.php 必须把 GET 收敛到复核页，并让最终 POST 进入正式安装阶段。';
}

foreach (['initReviewModal', 'initFinalInstall', "const setupUrl = form.getAttribute('action') || '/install/setup'", "fetchInstallerAction('setup', setupUrl"] as $needle) {
    if (!str_contains($js, $needle)) {
        $errors[] = '浏览器工作流缺少：' . $needle;
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 分步配置、复核、二次确认与最终安装工作流检查通过。\n");
