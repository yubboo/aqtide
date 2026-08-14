<?php
declare(strict_types=1);

/**
 * AqTide 开发源码统一审核入口。
 */

$root = dirname(__DIR__);
$checks = [
    '源码规范' => $root . '/tools/check-source.php',
    '架构与目录边界' => $root . '/tools/check-architecture.php',
    '项目规则与 AqTide Skill' => $root . '/tools/check-project-rules.php',
    'i18n 一致性' => $root . '/tools/check-i18n.php',
    'AqTpl 编译' => $root . '/tools/check-template.php',
    'Installer Smoke Test' => $root . '/tests/installer-smoke.php',
    'Installer 全屏欢迎页' => $root . '/tests/installer-welcome-layout.php',
    'Installer 许可显式确认' => $root . '/tests/installer-license.php',
    'Installer 真实阶段轨道' => $root . '/tests/installer-progress.php',
    'Installer 数据连接字段反馈与刷新稳定' => $root . '/tests/installer-connection-feedback.php',
    'Installer 正式安装实时进度' => $root . '/tests/installer-transaction-progress.php',
    'Installer 响应式布局' => $root . '/tests/installer-responsive.php',
    'Installer 统一可视舞台' => $root . '/tests/installer-unified-stage.php',
    'Installer 环境检测布局' => $root . '/tests/installer-environment-layout.php',
    'Installer 语言与密码体验' => $root . '/tests/installer-ux-polish.php',
    'Installer 性能与安全层' => $root . '/tests/installer-security-performance.php',
    'Installer 分步安装工作流' => $root . '/tests/installer-workflow.php',
    'Installer 安装后自删除边界' => $root . '/tests/installer-cleanup.php',
    'Installer HTTP 路由' => $root . '/tests/installer-routing.php',
    'Installer OpenResty 路由' => $root . '/tests/installer-nginx-routing.php',
    'Installer 重复安装硬锁' => $root . '/tests/installer-lock.php',
    '数据库可移植性' => $root . '/tests/database-portability.php',
    '数据平台基础' => $root . '/tests/data-platform.php',
    'AEC 扩展中心客户端' => $root . '/tests/extension-center.php',
    'UI 设计工程' => $root . '/tools/check-ui.php',
    '后台认证与 Dashboard' => $root . '/tests/admin-auth.php',
    'Smoke Test' => $root . '/tests/smoke.php',
    '安全测试' => $root . '/tests/template-security.php',
    '主题系统迁移' => $root . '/tests/theme-system.php',
];

$failed = false;

// ==================== 开始：逐项审核 ====================
foreach ($checks as $name => $script) {
    fwrite(STDOUT, "\n[审核] {$name}\n");

    $output = [];
    $status = 0;
    exec(
        escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' 2>&1',
        $output,
        $status
    );

    fwrite(STDOUT, implode(PHP_EOL, $output) . PHP_EOL);

    if ($status !== 0) {
        $failed = true;
        fwrite(STDERR, "[失败] {$name}\n");
    } else {
        fwrite(STDOUT, "[通过] {$name}\n");
    }
}
// ==================== 结束：逐项审核 ====================

exit($failed ? 1 : 0);
