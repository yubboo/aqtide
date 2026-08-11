<?php
declare(strict_types=1);

/**
 * AqTide 0.1.39 Installer 数据连接字段反馈与刷新稳定回归测试。
 */

$root = dirname(__DIR__);
require_once $root . '/autoload.php';
require_once $root . '/install/include/database.php';
$template = (string) file_get_contents($root . '/install/template/page.php');
$script = (string) file_get_contents($root . '/install/static/install.js');
$css = (string) file_get_contents($root . '/install/static/install.css');
$index = (string) file_get_contents($root . '/install/index.php');
$database = (string) file_get_contents($root . '/install/include/database.php');
$rules = (string) file_get_contents($root . '/docs/DEVELOPMENT-RULES.md');
$review = (string) file_get_contents($root . '/docs/CODE-REVIEW.md');
$errors = [];

// ==================== 开始：硬刷新首屏稳定 ====================
if (!str_contains($template, 'style="--aq-install-progress: <?= $installProgress ?>%;"')) {
    $errors[] = '顶部进度没有由服务端在首屏 HTML 中直接输出 CSS 变量，刷新仍可能先画错误位置再由 JS 修正。';
}
if (!str_contains($template, "3 => \$databaseDriver === '' ? 48 : 52")) {
    $errors[] = '数据库步骤服务端进度与前端 48/52 状态没有保持一致，刷新可能发生二次位移。';
}
if (str_contains($css, ".stage {\n    width: min(100%, 800px);\n    margin: 0 auto;\n    animation:")) {
    $errors[] = '普通 Installer 舞台仍带硬刷新入场动画。';
}
if (!str_contains($css, '[data-installer-root].is-entering .stage')) {
    $errors[] = '无感步骤切换没有独立作用域，禁止为了消除刷新抖动而把交互切换反馈一并删掉。';
}
if (!str_contains($css, 'var(--aq-install-progress, 0%)')) {
    $errors[] = '顶部进度 CSS 缺少安全 fallback。';
}

if (str_contains($template, 'check-scan-progress') || str_contains($script, 'data-check-progress') || str_contains($css, '.check-scan-progress')) {
    $errors[] = '环境检测页出现第二条进度条；除顶部统一进度条外，只允许正式安装事务页拥有独立动态进度条。';
}
if (!str_contains($css, 'padding: 40px 30px 44px;')) {
    $errors[] = '统一桌面内容舞台没有保留 0.1.39 增加后的上下呼吸空间。';
}
// ==================== 结束：硬刷新首屏稳定 ====================

// ==================== 开始：自定义字段级验证 ====================
if (str_contains($script, 'reportValidity(')) {
    $errors[] = '数据库测试仍在调用浏览器 reportValidity 原生“请填写此字段”气泡。';
}
foreach ([
    'validateDatabaseTestFields',
    'setConnectionFieldError',
    'clearConnectionFieldError',
    'applyServerConnectionFieldErrors',
    'field-row__connection-error',
] as $required) {
    if (!str_contains($script, $required) && !str_contains($css, $required)) {
        $errors[] = '缺少数据库 / Redis 字段级反馈能力：' . $required;
    }
}
if (!str_contains($script, '禁止在显示错误后再次 markDatabaseTestStale() 把提示清空')) {
    $errors[] = '数据库测试失败后保留错误提示的回归约束缺失。';
}
if (!str_contains($index, "'fieldErrors' => \$fieldErrors")
    || !str_contains($database, 'function aq_install_connection_error_context')) {
    $errors[] = '服务器没有返回数据库 / Redis 真实连接错误对应字段。';
}
foreach (['redis_auth', 'redis_connect', 'redis_database', 'db_auth', 'db_name', 'db_host', 'db_connect'] as $code) {
    if (!str_contains($database, "'code' => '{$code}'")) {
        $errors[] = '连接错误分类缺少：' . $code;
    }
}
// ==================== 结束：自定义字段级验证 ====================

// ==================== 开始：真实错误字段归类函数 ====================
$cases = [
    [new RuntimeException('数据库拒绝登录，请检查用户名和密码。'), 'db_auth', ['db_user', 'db_password']],
    [new RuntimeException('数据库不存在，请先在面板中创建数据库。'), 'db_name', ['db_name']],
    [new RuntimeException('无法连接数据库服务，请检查数据库地址、端口以及服务状态。'), 'db_connect', ['db_host', 'db_port']],
    [new RuntimeException('Redis 密码验证失败。', 0, new RuntimeException('WRONGPASS')), 'redis_auth', ['redis_password']],
    [new RuntimeException('Redis 数据库选择失败。'), 'redis_database', ['redis_database']],
];
foreach ($cases as [$exception, $expectedCode, $expectedFields]) {
    $context = aq_install_connection_error_context($exception);
    if (($context['code'] ?? '') !== $expectedCode || ($context['fields'] ?? []) !== $expectedFields) {
        $errors[] = '连接错误字段归类结果不正确：' . $expectedCode;
    }
}
// ==================== 结束：真实错误字段归类函数 ====================

// ==================== 开始：项目级回归规则 ====================
if (!str_contains($rules, '稳定功能冻结与回归保护')
    || !str_contains($rules, '首屏不允许 hydration 位移')
    || !str_contains($rules, '同一职责只保留一个主实现')) {
    $errors[] = '开发硬规则没有写入稳定功能冻结、单一实现和首屏稳定要求。';
}
if (!str_contains($review, '本次需求之外、已经验收正常的行为保持不变')
    || !str_contains($review, '本次如果修复的是回归问题，已经新增对应自动回归检查')) {
    $errors[] = '代码审核清单没有加入回归保护门槛。';
}
// ==================== 结束：项目级回归规则 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 数据连接字段反馈与刷新稳定回归测试通过。\n");
