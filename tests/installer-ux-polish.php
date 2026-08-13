<?php
declare(strict_types=1);

/**
 * AqTide 0.1.45 Installer 管理员表单与密码体验回归测试。
 */

$root = dirname(__DIR__);
require_once $root . '/install/include/database.php';
$template = (string) file_get_contents($root . '/install/template/page.php');
$css = (string) file_get_contents($root . '/install/static/install.css');
$js = (string) file_get_contents($root . '/install/static/install.js');
$database = (string) file_get_contents($root . '/install/include/database.php');
$errors = [];

// ==================== 开始：语言菜单 ====================
if (!str_contains($template, 'class="locale-menu')
    || !str_contains($template, 'locale-menu__panel')
    || str_contains($template, 'id="locale-switch"')) {
    $errors[] = 'Installer 语言选择必须使用统一自定义语言菜单，不能退回原生 select 双逻辑。';
}
if (!str_contains($css, '.locale-menu__trigger')
    || !str_contains($css, '.locale-menu__option.is-active')
    || !str_contains($css, '.is-touch-device .locale-menu__panel')) {
    $errors[] = '语言菜单缺少玻璃菜单、当前项状态或触控设备稳定降级。';
}
// ==================== 结束：语言菜单 ====================

// ==================== 开始：管理员密码 ====================
if (!str_contains($template, 'name="admin_user"')
    || !str_contains($template, 'minlength="1"')
    || !str_contains($template, 'name="admin_password_confirm"')
    || !str_contains($template, 'minlength="8"')
    || !str_contains($template, 'maxlength="128"')
    || !str_contains($template, 'data-password-strength-input')
    || !str_contains($template, 'data-password-confirm-input')
    || !str_contains($template, 'data-password-strength')) {
    $errors[] = '管理员表单必须支持 1 字符用户名、二次密码确认与 8-128 字符实时强度组件。';
}
if (!str_contains($database, "mb_strlen(\$adminUsername, 'UTF-8')")
    || !str_contains($database, '$adminUsernameLength < 1')
    || !str_contains($database, "mb_strlen(\$adminPassword, 'UTF-8')")
    || !str_contains($database, '$adminPasswordLength < 8')
    || !str_contains($database, '$adminPasswordLength > 128')
    || !str_contains($database, 'hash_equals($adminPassword, $adminPasswordConfirm)')) {
    $errors[] = '服务端没有同步执行 1-64 字符用户名、8-128 字符密码与二次密码确认。';
}
if (!str_contains($js, 'function updatePasswordStrength(input)')
    || !str_contains($js, 'function updatePasswordConfirmation(password, confirm)')
    || !str_contains($js, "level = 'very-strong'")
    || !str_contains($js, "meter.classList.toggle('is-visible', visible)")
    || !str_contains($js, '/[A-Z]/.test(value)')
    || !str_contains($js, '/[0-9]/.test(value)')) {
    $errors[] = '管理员密码强度/二次确认没有按要求实时联动，或空密码时仍显示强度区域。';
}
if (!str_contains($css, '.password-strength__track')
    || !str_contains($css, '.password-strength-slot')
    || !str_contains($css, 'min-height: 30px')
    || !str_contains($css, '.password-strength-slot .password-strength.is-visible')
    || !str_contains($css, '#ef7b82')
    || !str_contains($css, '#f0a873')
    || !str_contains($css, '#8fc4e9')
    || !str_contains($css, '#e9b5cd')
    || !str_contains($template, 'data-password-strength-icon')
    || !str_contains($js, "track.setAttribute('aria-valuenow'")) {
    $errors[] = '管理员密码强度必须保留红→橙→浅蓝→浅粉四档反馈，并显示动态图标与提示文字。';
}
if (!str_contains($template, 'data-password-toggle')
    || !str_contains($template, 'class="password-visibility-toggle"')
    || !str_contains($js, "closest('[data-password-toggle]')")
    || !str_contains($js, "input.type = reveal ? 'text' : 'password'")
    || !str_contains($css, '.password-input-wrap input::-ms-reveal')
    || !str_contains($css, '.password-visibility-toggle.is-visible')) {
    $errors[] = '管理员密码必须使用唯一一套 Installer 常驻小眼睛，并隐藏 Edge 原生 reveal，避免点击一次后控件消失。';
}
if (str_contains($template, 'data-toggle-password')
    || str_contains($template, 'class="input-action"')
    || str_contains($js, 'showPassword')
    || str_contains($js, 'hidePassword')
    || str_contains($css, '.input-action')) {
    $errors[] = '旧版文字式密码显隐逻辑不得重新进入 Installer；只能保留统一的 data-password-toggle 常驻图标实现。';
}
// ==================== 结束：管理员密码 ====================


// ==================== 开始：管理员用户名与二次密码功能验证 ====================
if (function_exists('mb_strlen')) {
    try {
        $site = aq_install_site_payload([
            'site_name' => 'AqTide',
            'site_url' => 'https://example.com',
            'admin_user' => '鱼',
            'admin_email' => 'admin@example.com',
            'admin_password' => 'AqTide#2026!',
            'admin_password_confirm' => 'AqTide#2026!',
        ], true);
        if (($site['admin_user'] ?? '') !== '鱼') {
            $errors[] = '单个中文字符管理员用户名没有被服务端正确保留。';
        }
    } catch (Throwable $error) {
        $errors[] = '单个中文字符管理员用户名应允许使用：' . $error->getMessage();
    }

    try {
        aq_install_site_payload([
            'site_name' => 'AqTide',
            'site_url' => 'https://example.com',
            'admin_user' => '鱼',
            'admin_email' => 'admin@example.com',
            'admin_password' => 'AqTide#2026!',
            'admin_password_confirm' => 'different-password',
        ], true);
        $errors[] = '两次管理员密码不一致时服务端必须拒绝。';
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(), '不一致')) {
            $errors[] = '二次密码不一致返回了意外错误：' . $error->getMessage();
        }
    }
}
// ==================== 结束：管理员用户名与二次密码功能验证 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 语言菜单与管理员密码体验回归测试通过。\n");
