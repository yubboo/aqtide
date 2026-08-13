<?php
declare(strict_types=1);

/**
 * Installer 0.1.24 性能与安全层回归检查。
 */

$root = dirname(__DIR__);
$errors = [];
$js = (string) file_get_contents($root . '/install/static/install.js');
$css = (string) file_get_contents($root . '/install/static/install.css');
$boot = (string) file_get_contents($root . '/install/static/install-boot.js');
$template = (string) file_get_contents($root . '/install/template/page.php');
$install = (string) file_get_contents($root . '/install/include/install.php');
$state = (string) file_get_contents($root . '/install/include/state.php');
$index = (string) file_get_contents($root . '/install/index.php');
$cleanup = (string) file_get_contents($root . '/install/cleanup.php');

// ==================== 开始：倒计时与轨道解耦 ====================
if (str_contains($js, 'readingRatio')) {
    $errors[] = '许可倒计时仍被映射为连续进度。';
}
$stepTwoBlock = preg_match('/if \(step === 2\) \{[\s\S]{0,700}?\n\s*\}/', $js, $matches) === 1
    ? (string) ($matches[0] ?? '')
    : '';
if ($stepTwoBlock === ''
    || !str_contains($stepTwoBlock, 'target: 14')
    || str_contains($stepTwoBlock, 'licenseRemaining')
    || str_contains($stepTwoBlock, 'readingRatio')) {
    $errors[] = '许可轨道必须使用固定阶段位置，不能随 10 秒倒计时逐秒移动。';
}
$countdownBlock = preg_match('/navigation\.licenseTimer = window\.setInterval\(\(\) => \{[\s\S]{0,950}?\}, 1000\);/', $js, $matches) === 1
    ? (string) ($matches[0] ?? '')
    : '';
if ($countdownBlock === ''
    || !str_contains($countdownBlock, 'licenseCountdownText.textContent')
    || str_contains($countdownBlock, 'refreshInstallProgress')
    || str_contains($countdownBlock, 'scheduleInstallProgress')) {
    $errors[] = '10 秒倒计时只能更新文字，禁止触发顶部粒子轨道。';
}
// ==================== 结束：倒计时与轨道解耦 ====================

// ==================== 开始：前端性能 ====================
if (!str_contains($js, 'scheduleInstallProgress')) {
    $errors[] = '高频状态更新缺少 requestAnimationFrame 合并机制。';
}
if (str_contains($js, 'getComputedStyle(progress)')) {
    $errors[] = '进度刷新仍触发 getComputedStyle 强制样式读取。';
}
foreach ([
    'animation: aq-particle-stream-near 2800ms linear infinite',
    'animation: aq-particle-stream-mid 4300ms linear infinite',
    'animation: aq-progress-breathe 3200ms',
    'animation: aq-progress-shine 4200ms',
] as $requiredAnimation) {
    if (!str_contains($css, $requiredAnimation)) {
        $errors[] = '顶部阶段轨道已验收动态效果被删除：' . $requiredAnimation;
    }
}
if (str_contains($template, 'style="--aq-install-progress:')) {
    $errors[] = '严格 CSP 下禁止用 HTML 内联 style 初始化顶部阶段进度。';
}
foreach ([14, 34, 52, 66, 82, 94] as $progressValue) {
    if (!str_contains($css, '.install-progress[data-progress="' . $progressValue . '"]')) {
        $errors[] = '顶部阶段轨道缺少外部 CSS 首屏映射：' . $progressValue . '%';
    }
}
foreach (['--aq-progress-near-delay', '--aq-progress-mid-delay', '--aq-progress-shine-delay', '--aq-progress-breathe-delay'] as $phaseVar) {
    if (str_contains($css, $phaseVar) || str_contains($boot, $phaseVar)) {
        $errors[] = '禁止使用相位变量补丁重写已验收顶部动画：' . $phaseVar;
    }
}
if (str_contains($js, 'const topValue = 94 +')
    || str_contains($js, "progress.style.setProperty('--aq-install-progress', `\${topValue}%`)")) {
    $errors[] = '最终安装事务不得再驱动顶部阶段轨道；真实动态进度只允许出现在 transaction-progress。';
}
if (!str_contains($css, '.is-touch-device .install-progress__particles--mid')) {
    $errors[] = '触控设备没有减少顶部静态装饰层。';
}
if (!str_contains($css, '.is-touch-device .transaction-progress__particles--mid')) {
    $errors[] = '最终安装事务轨道在触控设备上没有减少持续合成层。';
}
// ==================== 结束：前端性能 ====================

// ==================== 开始：浏览器与请求安全 ====================
if (str_contains($template, '<script>document.documentElement')) {
    $errors[] = 'Installer 仍存在内联可执行脚本，无法收紧 CSP。';
}
if (!str_contains($template, 'install-boot.js') || !str_contains($template, '<template id="aqtide-installer-runtime"')) {
    $errors[] = 'Installer 首屏脚本/Runtime 还未改为 CSP 兼容结构。';
}
foreach ([
    'Content-Security-Policy',
    'X-Frame-Options: DENY',
    'Referrer-Policy: no-referrer',
    "session.use_strict_mode",
    "samesite' => 'Strict'",
    'aq_install_assert_same_origin_request',
    'aq_install_rate_limit',
    'aq_install_enforce_request_size',
] as $needle) {
    if (!str_contains($install, $needle)) {
        $errors[] = 'Installer 安全层缺少：' . $needle;
    }
}
if (!str_contains($state, 'aq_install_acquire_execution_lock') || !str_contains($index, 'aq_install_acquire_execution_lock($root)')) {
    $errors[] = '最终安装缺少跨 Session 全局执行锁。';
}
if (!str_contains($state, "fopen(\$target, 'x+b')") || !str_contains($state, 'Installer 拒绝覆盖')) {
    $errors[] = 'aq-config.php / install.lock 缺少 no-clobber 发布语义。';
}
if (!str_contains($cleanup, "REQUEST_METHOD'] !== 'POST'")
    || !str_contains($cleanup, 'aq_install_verify_csrf')
    || !str_contains($cleanup, 'aq_install_assert_same_origin_request')
    || !str_contains($cleanup, 'aq_install_completed_id')
    || !str_contains($cleanup, "hash_equals(\$lockId, \$completedId)")) {
    $errors[] = 'install/ 在线删除入口缺少 POST + CSRF + 同源 + 安装 ID 绑定。';
}
// ==================== 结束：浏览器与请求安全 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 性能与安全层检查通过。\n");
