<?php
declare(strict_types=1);

/**
 * AqTide 0.1.69 Installer 非数据库 Smoke Test。
 *
 * 本测试不依赖可用 MySQL 服务，只验证 Installer 的基础流程、
 * i18n、环境检测结构、数据库参数校验和配置原子写入边界。
 */

$root = dirname(__DIR__);

require $root . '/autoload.php';
require $root . '/install/include/install.php';
require $root . '/install/include/state.php';
require $root . '/install/include/check.php';
require $root . '/install/include/database.php';
require $root . '/install/include/config.php';

$errors = [];

// ==================== 开始：Installer 基础能力验证 ====================
if (aq_install_version($root) !== '0.1.69') {
    $errors[] = 'Installer 版本读取失败。';
}

require $root . '/source/i18n/zh-CN/install/lang_install.php';
if (!isset($clang) || !is_array($clang) || ($clang['steps_welcome_title'] ?? '') !== '欢迎') {
    $errors[] = 'Installer i18n 变量直载失败。';
}

$checks = aq_install_checks($root);
foreach (['runtime', 'required_extensions', 'optional_extensions', 'system_files', 'core_files', 'module_files', 'permissions', 'frontend_files', 'security'] as $group) {
    if (!isset($checks[$group]['rows']) || !is_array($checks[$group]['rows'])) {
        $errors[] = 'Installer 环境检测缺少分组：' . $group;
    }
}

$frontendCheckNames = array_map(
    static fn (array $row): string => (string) ($row['name'] ?? ''),
    $checks['frontend_files']['rows'] ?? []
);
foreach (['public/static/admin/admin.css', 'public/static/admin/admin.js'] as $adminAsset) {
    if (!in_array($adminAsset, $frontendCheckNames, true)) {
        $errors[] = 'Installer 环境检测未纳入当前 Vue Admin 生产资源：' . $adminAsset;
    }
}
foreach (['public/static/css/admin.css', 'public/static/js/admin.js'] as $legacyAdminAsset) {
    if (in_array($legacyAdminAsset, $frontendCheckNames, true)) {
        $errors[] = 'Installer 环境检测仍引用已迁移的旧后台资源：' . $legacyAdminAsset;
    }
}

$payload = aq_install_database_payload([
    'db_driver' => 'mysql',
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'aqtide',
    'db_user' => 'root',
    'db_prefix' => 'aq_',
]);

$support = aq_install_database_support();
try {
    aq_install_database_validate($payload);
    if (!$support['mysql']) {
        $errors[] = '缺少 PDO MySQL 时数据库校验没有阻止 MySQL。';
    }
} catch (RuntimeException $exception) {
    if ($support['mysql']) {
        $errors[] = '合法数据库参数被错误拒绝：' . $exception->getMessage();
    }
}

try {
    aq_install_database_validate(array_merge($payload, ['prefix' => '../bad']));
    $errors[] = '非法数据库表前缀没有被拒绝。';
} catch (RuntimeException) {
    // 预期行为，不记录错误。
}

$coreMigration = require $root . '/source/core/database/migrations/0.1.0.php';
$pgsqlSql = AqTide\Core\Database\Schema::compile((string) $coreMigration[1], 'aq_', 'pgsql');
if ($pgsqlSql === [] || !str_contains($pgsqlSql[0], 'BIGSERIAL')) {
    $errors[] = 'PostgreSQL Schema 转换未生成 BIGSERIAL 主键。';
}
// ==================== 结束：Installer 基础能力验证 ====================

// ==================== 开始：许可阅读状态验证 ====================
aq_install_reject_license();
aq_install_license_begin();
if (aq_install_license_accepted()) {
    $errors[] = '许可拒绝后仍被标记为已接受。';
}
if (aq_install_license_ready()) {
    $errors[] = '许可页刚打开时不应立即开放确认。';
}
aq_install_mark_license_read();
if (!aq_install_license_ready()) {
    $errors[] = '许可正文阅读完成后未开放确认。';
}
try {
    aq_install_accept_license(null, '阅读门槛未完成', '协议确认未完成');
    $errors[] = '许可阅读完成后未勾选显式协议确认仍被接受。';
} catch (RuntimeException) {
    // 预期行为：阅读完成不等于许可接受。
}
if (aq_install_license_accepted()) {
    $errors[] = '未提交显式协议确认时许可状态不应被写入。';
}
aq_install_accept_license('1', '阅读门槛未完成', '协议确认未完成');
if (!aq_install_license_accepted()) {
    $errors[] = '显式勾选协议确认后许可接受状态写入失败。';
}
aq_install_reject_license();

$licenseLanguage = require $root . '/source/i18n/zh-CN/install/lang_install.php';
$licenseText = is_array($licenseLanguage) ? trim((string) ($licenseLanguage['license_document'] ?? '')) : '';
if (strlen($licenseText) < 5000) {
    $errors[] = 'Installer zh-CN 语言包许可正文过短，缺少完整安装与使用边界。';
}
foreach ([
    '用户须知',
    '当前阶段允许的使用范围',
    '站点数据、内容与运营责任',
    '安装器、升级与安全边界',
    '插件、主题、AqTideEC 与第三方组件',
    '禁止的安全与供应链行为',
    '有限担保与风险说明',
    '安装确认',
] as $requiredSection) {
    if (!str_contains($licenseText, $requiredSection)) {
        $errors[] = 'Installer 许可正文缺少章节：' . $requiredSection;
    }
}
if (!str_contains($licenseText, '倒计时或滚动行为只用于开放确认区域，不等同于自动接受协议')) {
    $errors[] = 'Installer 许可正文没有明确阅读门槛不等同于自动接受。';
}
if (!str_contains($licenseText, '用户必须主动勾选“我已同意并遵守协议”')) {
    $errors[] = 'Installer 许可正文没有明确第二道显式勾选确认。';
}
$templateSource = (string) file_get_contents($root . '/install/template/page.php');
if (!str_contains($templateSource, 'name="agreement_confirm"') || !str_contains($templateSource, 'form="license-accept-form"')) {
    $errors[] = 'Installer 许可页缺少与接受表单绑定的 agreement_confirm Checkbox。';
}
$installerJs = (string) file_get_contents($root . '/install/static/install.js');
if (!str_contains($installerJs, 'licenseCheckbox.checked') || !str_contains($installerJs, 'syncLicenseConfirmation')) {
    $errors[] = 'Installer 前端没有把显式勾选作为“同意并继续”的第二道门槛。';
}
// ==================== 结束：许可阅读状态验证 ====================

// ==================== 开始：aq-config 原子生成验证 ====================
$tempRoot = sys_get_temp_dir() . '/aqtide-installer-' . bin2hex(random_bytes(6));
if (!mkdir($tempRoot, 0775, true) && !is_dir($tempRoot)) {
    $errors[] = '无法创建 Installer 测试临时目录。';
} else {
    try {
        $installationId = bin2hex(random_bytes(16));
        $tempConfig = aq_install_prepare_config(
            $tempRoot,
            $payload,
            'https://example.test',
            'zh-CN',
            $installationId
        );
        $tempLock = aq_install_prepare_lock($tempRoot, '0.1.44', $installationId);

        if (!is_file($tempConfig) || is_file($tempRoot . '/aq-config.php')) {
            $errors[] = 'Installer 临时配置预写边界异常。';
        }

        aq_install_commit_lock($tempRoot, $tempLock);
        aq_install_commit_config($tempRoot, $tempConfig);
        if (!is_file($tempRoot . '/aq-config.php') || !is_file($tempRoot . '/storage/private/install.lock')) {
            $errors[] = 'Installer aq-config.php / install.lock 原子激活失败。';
        }

        try {
            aq_install_prepare_config(
                $tempRoot,
                $payload,
                'https://example.test',
                'zh-CN',
                bin2hex(random_bytes(16))
            );
            $errors[] = 'Installer 没有保护已有 aq-config.php / install.lock。';
        } catch (RuntimeException) {
            // 预期行为，不记录错误。
        }
    } finally {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($tempRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($tempRoot);
    }
}
// ==================== 结束：aq-config 原子生成验证 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer Smoke Test 通过。\n");
