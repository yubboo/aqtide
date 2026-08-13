<?php
declare(strict_types=1);

/**
 * AqTide 0.1.24 Installer 响应式布局回归测试。
 *
 * 重点阻止欢迎页重新出现“移动端标题一字一行”的隐式 Grid 列冲突：
 * - welcome-shell 必须使用 Flex 主布局；
 * - 触控设备必须强制纵向单列；
 * - 卡片区域继续使用 Grid 自适应列数；
 * - welcome-copy / welcome-overview 禁止再通过 grid-row 强制同一行。
 */

$root = dirname(__DIR__);
$cssFile = $root . '/install/static/install.css';
$pageFile = $root . '/install/template/page.php';
$errors = [];

$css = is_file($cssFile) ? (string) file_get_contents($cssFile) : '';
$page = is_file($pageFile) ? (string) file_get_contents($pageFile) : '';

if ($css === '') {
    $errors[] = '缺少 Installer CSS。';
}

if (!str_contains($css, '0.1.24 Flex/Grid 响应式统一')) {
    $errors[] = '缺少 0.1.24 Flex/Grid 响应式统一规则。';
}

if (preg_match('/\.welcome-shell\s*\{[\s\S]{0,260}?display:\s*flex;/i', $css) !== 1) {
    $errors[] = 'welcome-shell 必须以 Flex 作为主布局。';
}

if (str_contains($css, 'grid-template-columns: minmax(0, 1.08fr) minmax(360px, .92fr)')) {
    $errors[] = 'welcome-shell 禁止重新使用旧桌面 Grid 最小列宽。';
}

if (preg_match('/\.welcome-copy\s*,\s*\.welcome-overview\s*\{[\s\S]{0,120}?grid-row\s*:/i', $css) === 1) {
    $errors[] = 'welcome-copy 与 welcome-overview 禁止再强制同一 grid-row；这会在手机单列时生成隐式第二列。';
}

if (preg_match('/\.is-touch-device\s+\.welcome-shell\s*\{[\s\S]{0,260}?flex-direction:\s*column;/i', $css) !== 1) {
    $errors[] = '真实触控设备必须强制欢迎页纵向单列，避免“桌面版网站”绕过窄屏媒体查询。';
}

if (preg_match('/@media\s*\(min-width:\s*981px\)\s*\{[\s\S]*?\.is-touch-device\s+\.welcome-shell\s*\{[\s\S]{0,320}?flex-direction:\s*row;/i', $css) !== 1) {
    $errors[] = '宽屏触控桌面必须恢复欢迎页双栏布局，不能被移动端单列规则覆盖。';
}

if (preg_match('/\.welcome-capabilities\s*\{[\s\S]{0,180}?display:\s*grid;[\s\S]{0,180}?grid-template-columns:\s*repeat\(auto-fit/i', $css) !== 1) {
    $errors[] = '欢迎能力卡必须由 Grid 自适应列数。';
}

if (!str_contains($css, '.database-choice-grid') || !str_contains($css, '.check-gallery')) {
    $errors[] = '数据库与环境检测卡片 Grid 不完整。';
}

if (preg_match('/\.database-choice-grid--primary\s*\{[^}]*grid-template-columns:\s*repeat\(3,\s*minmax\(0,\s*1fr\)\)/is', $css) !== 1
    || !str_contains($css, '.database-choice__redis .database-choice-card')
    || !str_contains($css, 'width: calc((100% - (2 * var(--database-card-gap))) / 3);')) {
    $errors[] = '宽屏数据库选择必须保持三个主数据库同排，Redis 独占下一行居中。';
}

if (preg_match('/\.is-touch-device\s+\.database-choice-grid\s*\{[^}]*grid-template-columns:/is', $css) === 1) {
    $errors[] = '触控设备标记不得在宽屏覆盖数据库卡片的三列布局。';
}

if (!str_contains($css, ".database-choice-grid,\n    .form-grid,")
    || !str_contains($css, 'grid-template-columns: minmax(0, 1fr);')) {
    $errors[] = '窄屏卡片 Grid 必须收敛为 minmax(0, 1fr) 单列。';
}

if (!str_contains($page, '<section class="welcome-shell"')
    || !str_contains($page, '<div class="welcome-copy">')
    || !str_contains($page, '<aside class="welcome-overview"')) {
    $errors[] = '欢迎页 Flex 所需 DOM 边界不完整。';
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 响应式布局回归测试通过。\n");
