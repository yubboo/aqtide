<?php
declare(strict_types=1);

/**
 * AqTide 0.1.45 Installer 数据连接字段反馈与刷新稳定回归测试。
 */

$root = dirname(__DIR__);
require_once $root . '/autoload.php';
require_once $root . '/install/include/database.php';
$template = (string) file_get_contents($root . '/install/template/page.php');
$script = (string) file_get_contents($root . '/install/static/install.js');
$boot = (string) file_get_contents($root . '/install/static/install-boot.js');
$css = (string) file_get_contents($root . '/install/static/install.css');
$index = (string) file_get_contents($root . '/install/index.php');
$database = (string) file_get_contents($root . '/install/include/database.php');
$rules = (string) file_get_contents($root . '/docs/rules/development.md');
$review = (string) file_get_contents($root . '/docs/rules/review.md');
$zhDatabaseLanguage = (string) file_get_contents($root . '/source/i18n/zh-CN/install/lang_database.php');
$zhTwDatabaseLanguage = (string) file_get_contents($root . '/source/i18n/zh-TW/install/lang_database.php');
$enDatabaseLanguage = (string) file_get_contents($root . '/source/i18n/en-US/install/lang_database.php');
$errors = [];

// ==================== 开始：硬刷新首屏稳定 ====================
// Installer CSP 是 style-src 'self'：首屏真实进度必须由外部 CSS 命中，不能再写 HTML 内联 style。
if (str_contains($template, 'style="--aq-install-progress:')) {
    $errors[] = '顶部进度仍依赖 HTML 内联 style；严格 CSP 会忽略它并让进度回到 0%。';
}
foreach ([14, 22, 34, 46, 48, 52, 66, 82, 94] as $progressValue) {
    $rule = '.install-progress[data-progress="' . $progressValue . '"] { --aq-install-progress: ' . $progressValue . '%; }';
    if (!str_contains($css, $rule)) {
        $errors[] = '外部 CSS 缺少 CSP 安全首屏进度映射：' . $progressValue . '%';
    }
}
if (!str_contains($script, 'if (!animateProgress)')
    || !str_contains($script, '绝不再次 setProperty 改写几何位置')) {
    $errors[] = '硬刷新初始化仍可能由 JavaScript 二次改写顶部进度几何位置。';
}
foreach (['--aq-progress-near-delay', '--aq-progress-mid-delay', '--aq-progress-shine-delay', '--aq-progress-breathe-delay'] as $phaseVar) {
    if (str_contains($boot, $phaseVar) || str_contains($css, $phaseVar)) {
        $errors[] = '禁止重新引入动画相位补丁覆盖已验收顶部动态：' . $phaseVar;
    }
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

foreach (['data-database-test-status', 'data-database-test-status-label', 'data-database-test-status-icon'] as $statusHook) {
    if (!str_contains($template, $statusHook)) {
        $errors[] = '数据库底栏缺少检测状态提醒节点：' . $statusHook;
    }
}
foreach (['database-test-modal', 'data-database-modal-close', 'data-database-modal-icon', 'aria-haspopup="dialog"', 'aria-controls="database-test-modal"'] as $modalHook) {
    if (!str_contains($template, $modalHook)) {
        $errors[] = '数据库检测详情弹窗缺少节点或可访问性钩子：' . $modalHook;
    }
}
$modalPosition = strpos($template, 'class="install-confirm-modal database-test-modal"');
$resultPosition = strpos($template, 'id="database-result"');
if ($modalPosition === false || $resultPosition === false || $resultPosition < $modalPosition) {
    $errors[] = '数据库连接详情仍停留在表单内容区，没有收纳到检测详情弹窗。';
}
foreach (['setDatabaseTestStatus', "setDatabaseTestStatus('testing')", "setDatabaseTestStatus(data.safe ? 'passed' : 'failed')", "setDatabaseTestStatus('stale')"] as $statusBehavior) {
    if (!str_contains($script, $statusBehavior)) {
        $errors[] = '数据库检测结果状态链缺少：' . $statusBehavior;
    }
}
foreach (['initDatabaseTestModal', 'closeDatabaseTestModal', 'trigger.addEventListener(\'click\', openModal)', 'modal.querySelectorAll(\'[data-database-modal-close]\')'] as $modalBehavior) {
    if (!str_contains($script, $modalBehavior)) {
        $errors[] = '数据库检测状态没有接入详情弹窗交互：' . $modalBehavior;
    }
}
foreach (['.database-test-status.is-passed', '.database-test-status.is-failed', '.database-test-status[hidden]', '.connection-result[hidden]', 'visibility: hidden;', 'min-height: 52px;'] as $statusStyle) {
    if (!str_contains($css, $statusStyle)) {
        $errors[] = '数据库底栏检测状态缺少样式：' . $statusStyle;
    }
}
foreach (['.database-test-modal__panel', '.database-test-modal__heading', '.database-test-modal .connection-result', 'backdrop-filter: blur(12px)'] as $modalStyle) {
    if (!str_contains($css, $modalStyle)) {
        $errors[] = '数据库检测详情弹窗缺少视觉样式：' . $modalStyle;
    }
}
foreach ([$zhDatabaseLanguage, $zhTwDatabaseLanguage, $enDatabaseLanguage] as $databaseLanguage) {
    foreach (['test_status_testing', 'test_status_passed', 'test_status_failed', 'test_result_eyebrow', 'test_result_title', 'test_result_close'] as $statusKey) {
        if (!str_contains($databaseLanguage, "'{$statusKey}'")) {
            $errors[] = '数据库检测状态缺少多语言文案：' . $statusKey;
        }
    }
}

if (str_contains($template, 'check-scan-progress') || str_contains($script, 'data-check-progress') || str_contains($css, '.check-scan-progress')) {
    $errors[] = '环境检测页出现第二条进度条；除顶部统一进度条外，只允许正式安装事务页拥有独立动态进度条。';
}
if (!str_contains($css, 'padding: 40px 30px 44px;')) {
    $errors[] = '统一桌面内容舞台没有保留已经验收的上下呼吸空间。';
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
foreach (['redis_auth', 'redis_connect', 'redis_database', 'db_auth', 'db_privilege', 'db_name', 'db_host', 'db_connect'] as $code) {
    if (!str_contains($database, "'code' => '{$code}'")) {
        $errors[] = '连接错误分类缺少：' . $code;
    }
}
if (!str_contains($database, 'function aq_install_database_host_is_valid')
    || !str_contains($script, 'function isValidDatabaseHost')) {
    $errors[] = '数据库地址缺少主机名/IP 格式校验。';
}
foreach ([
    '127.0.0.1' => true,
    '127.0.0.123' => true,
    '127.0.0.1.22' => false,
    '127.0.0.1.22.' => false,
    'localhost' => true,
    'db.example.com' => true,
    '999.999.999.999' => false,
    'db..example.com' => false,
    '[::1]' => true,
] as $host => $expected) {
    if (aq_install_database_host_is_valid($host) !== $expected) {
        $errors[] = '数据库地址格式校验结果不正确：' . $host;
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
$cases[] = [
    new RuntimeException('database connection failed', 0, new PDOException('SQLSTATE[HY000] [2003] No connection could be made because the target machine actively refused it', 2003)),
    'db_port',
    ['db_port'],
];
$cases[] = [
    new RuntimeException('database connection failed', 0, new PDOException('SQLSTATE[HY000] [1044] Access denied for user to database', 1044)),
    'db_privilege',
    ['db_user'],
];
$cases[] = [
    new RuntimeException('database connection failed', 0, new PDOException('SQLSTATE[HY000] [1049] Unknown database', 1049)),
    'db_name',
    ['db_name'],
];
$cases[] = [
    new RuntimeException('database connection failed', 0, new PDOException('SQLSTATE[HY000] [2002] 由于连接方在一段时间后没有正确答复或连接的主机没有反应，连接尝试失败。', 2002)),
    'db_port',
    ['db_port'],
];
$cases[] = [
    new RuntimeException('数据库地址格式不正确，请填写合法的主机名或 IP 地址。'),
    'db_host_invalid',
    ['db_host'],
];
foreach ($cases as [$exception, $expectedCode, $expectedFields]) {
    $context = aq_install_connection_error_context($exception);
    if (($context['code'] ?? '') !== $expectedCode || ($context['fields'] ?? []) !== $expectedFields) {
        $errors[] = '连接错误字段归类结果不正确：' . $expectedCode;
    }
}
// ==================== 结束：真实错误字段归类函数 ====================

// ==================== 开始：项目级回归规则 ====================
if (!str_contains($rules, '稳定基线与最小改动流程')
    || !str_contains($rules, 'Installer 0.1.44 已验收顶部阶段进度基线')
    || !str_contains($rules, '首屏刷新稳定判定')
    || !str_contains($rules, '先搜索同职责实现')
    || !str_contains($rules, '修根因，不删功能')) {
    $errors[] = '开发硬规则没有写入稳定基线、单一实现、根因修复和首屏稳定要求。';
}
if (!str_contains($review, '本次需求之外、已经验收正常的行为保持不变')
    || !str_contains($review, '本次如果修复的是回归问题，已经新增对应自动回归检查')) {
    $errors[] = '代码审核清单没有加入回归保护门槛。';
}
if (!str_contains($zhDatabaseLanguage, 'localhost 或 127.0.0.1')
    || !str_contains($zhDatabaseLanguage, '实际主机名或 IP 地址')
    || !str_contains($zhDatabaseLanguage, 'validation_db_host_invalid')) {
    $errors[] = '数据库地址提示没有保留本机与远程主机填写方式，或格式校验文案缺失。';
}
if (!str_contains($database, 'function aq_install_database_detect_empty_partial_installation')
    || !str_contains($index, "'partialCanReset' => \$partialCanReset")
    || !str_contains($script, 'installation?.partialCanReset')) {
    $errors[] = '未完成且全空的 AqTide 表结构缺少安全清理入口。';
}
// ==================== 结束：项目级回归规则 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 数据连接字段反馈与刷新稳定回归测试通过。\n");
