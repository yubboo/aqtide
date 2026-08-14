<?php
declare(strict_types=1);

/**
 * AqTide 0.1.58 Installer 全屏欢迎页与暗色主题回归测试。
 */

$root = dirname(__DIR__);
$css = (string) file_get_contents($root . '/install/static/install.css');
$template = (string) file_get_contents($root . '/install/template/page.php');
$script = (string) file_get_contents($root . '/install/static/install.js');
$themeCss = (string) file_get_contents($root . '/public/static/css/theme/theme.css');
$themeBoot = (string) file_get_contents($root . '/public/static/js/theme/theme-boot.js');
$themeMode = (string) file_get_contents($root . '/public/static/js/theme/theme-mode.js');
$iconfont = (string) file_get_contents($root . '/public/static/fonts/alibaba/iconfont.css');
$errors = [];

foreach ([
    'body[data-step="1"] .welcome-page',
    'body[data-step="1"] .welcome-shell',
    'grid-template-rows: minmax(0, 1fr) auto auto',
    'backdrop-filter: blur(22px)',
    'body[data-step="1"] .welcome-copy',
    'body[data-step="1"] .welcome-overview',
    'body[data-step="1"] .welcome-clock',
    'font-family: "AqTide Pixel LCD7"',
    'body[data-step="1"] .locale-menu--welcome',
] as $needle) {
    if (!str_contains($css, $needle)) {
        $errors[] = 'Installer 全屏欢迎页缺少关键样式：' . $needle;
    }
}

if (!str_contains($template, '<main class="welcome-page">')
    || !str_contains($template, 'id="welcome-title"><?= $clang[\'welcome_title\'] ?></h1>')
    || !str_contains($template, 'class="button button--primary button--hero"')
    || !str_contains($template, 'button--hero__icon aq-iconfont icon-aixin')) {
    $errors[] = 'Installer 欢迎页核心结构或开始安装主操作缺失。';
}

if (!str_contains($script, 'function initWelcomeTitleTypewriter()')
    || !str_contains($script, "document.querySelector('#welcome-title')")
    || !str_contains($script, "measure.className = 'welcome-title__measure'")
    || !str_contains($css, '.welcome-title__measure')
    || str_contains($css, '.welcome-title__caret')
    || str_contains($script, "caret.className = 'welcome-title__caret'")) {
    $errors[] = 'Installer 欢迎页标题必须保留无光标、尺寸稳定的打字反馈。';
}

if (preg_match('/<style\b|\sstyle\s*=|<script(?![^>]*\bsrc=)/i', $template)) {
    $errors[] = 'Installer 欢迎页重新引入了内联 CSS/JS。';
}

if (!str_contains($template, 'data-welcome-clock')
    || !str_contains($template, 'data-clock-time')
    || !str_contains($script, 'function initWelcomeClock()')
    || !str_contains($script, 'data-clock-weekday-en')) {
    $errors[] = 'Installer 欢迎页缺少实时 Pixel LCD7 时间卡片。';
}

if (!str_contains($template, 'welcome-fonts-pending')
    || !str_contains($script, 'function initWelcomeFontGate()')
    || !str_contains($script, 'AqTide Alibaba Iconfont')
    || !str_contains($script, 'AqTide Pixel LCD7')
    || !str_contains($css, 'welcome-fonts-ready')) {
    $errors[] = 'Installer 欢迎页缺少字体准备闸门，强制刷新可能看到字体切换。';
}

if (str_contains($css, 'welcome-copy {\n        transform: translateY(-36px)')) {
    $errors[] = 'Installer 欢迎页不能用 transform 移动中间盒子，否则会改变顶部 fixed 元素的定位上下文。';
}

if (!str_contains($template, 'rel="preload"')
    || !str_contains($template, '/fonts/alibaba/iconfont.woff2')
    || !str_contains($template, '/fonts/pixel-lcd-7/Pixel-LCD-7.woff')
    || !str_contains((string) file_get_contents($root . '/public/static/fonts/pixel-lcd-7/pixel-lcd-7.css'), 'font-display: block')) {
    $errors[] = 'Installer 首屏字体资源缺少预加载或稳定显示策略。';
}

if (!str_contains($template, '/css/fonts/fonts.css?v=')
    || !str_contains($template, '$installFontsVersion')
    || !str_contains((string) file_get_contents($root . '/public/static/css/fonts/fonts.css'), '/static/fonts/alibaba/alibaba.css')
    || !str_contains($iconfont, "url('iconfont.woff2")
    || !is_file($root . '/public/static/fonts/alibaba/iconfont.woff2')) {
    $errors[] = 'Installer 必须加载本地 Iconfont 彩色字体资源。';
}

if (!str_contains($template, 'data-theme-toggle')
    || !str_contains($template, '/css/theme/theme.css?v=')
    || !str_contains($template, '/js/theme/theme-boot.js?v=')
    || !str_contains($template, '/js/theme/theme-mode.js?v=')
    || !str_contains($themeCss, '--aq-theme-page-start')
    || !str_contains($themeCss, ':root[data-theme="dark"]')
    || !str_contains($themeBoot, 'aqtide.theme-mode')
    || !str_contains($themeMode, 'window.AqTideTheme')
    || !str_contains($themeMode, 'aqtide:themechange')) {
    $errors[] = 'Installer theme mode assets or reusable API are missing.';
}

foreach ([
    '--aq-theme-page-start: #070707',
    '--aq-theme-page-end: #181818',
    '--aq-theme-accent: #dddddd',
] as $required) {
    if (!str_contains($themeCss, $required)) {
        $errors[] = 'Installer 暗色主题缺少中性黑阶变量：' . $required;
    }
}

foreach ([
    '#101722',
    '#171321',
    '#9bbcff',
    'rgba(57, 127, 190',
    'rgba(105, 95, 183',
    'rgba(165, 93, 151',
    'rgba(57, 141, 132',
] as $forbidden) {
    if (str_contains($themeCss . $css, $forbidden)) {
        $errors[] = 'Installer 暗色主题仍残留蓝/紫/青色调：' . $forbidden;
    }
}

if (str_contains($themeCss, 'data-theme-ready')
    || str_contains($themeMode, 'themeReady')
    || str_contains($css, '.welcome-fonts-pending .welcome-copy')) {
    $errors[] = 'Installer 主题或字体初始化不应在刷新时对整页内容做过渡或隐藏。';
}

if (preg_match('/body\[data-step="1"\] \.welcome-shell,\s+body\[data-step="1"\] \.is-touch-device \.welcome-shell\s*\{[\s\S]{0,260}?min-height:\s*88svh;[\s\S]{0,80}?height:\s*88svh;/i', $css) !== 1) {
    $errors[] = 'Installer 欢迎页主外壳必须使用 88svh 的最小高度和高度。';
}

if (preg_match('/@media\s*\(min-width:\s*981px\)[\s\S]*?body\[data-step="1"\] \.welcome-copy,\s+body\[data-step="1"\] \.is-touch-device \.welcome-copy\s*\{[\s\S]{0,180}?top:\s*50px;/i', $css) !== 1) {
    $errors[] = 'Installer 桌面欢迎页主内容盒子必须下移到 top: 50px。';
}

if (!str_contains($css, "body[data-step=\"1\"] .welcome-overview,\n    body[data-step=\"1\"] .is-touch-device .welcome-overview {\n        position: relative;\n        top: -75px;")) {
    $errors[] = 'Installer 桌面欢迎页能力盒子必须上移到 top: -75px。';
}

if (!str_contains($css, "body[data-step=\"1\"] .welcome-clock,\n    body[data-step=\"1\"] .is-touch-device .welcome-clock {\n        position: relative;\n        top: 50px;")) {
    $errors[] = 'Installer 桌面欢迎页时间盒子必须下移到 top: 50px。';
}

if (!str_contains($css, "body[data-step=\"1\"] .welcome-safety {\n    width: auto;\n    max-width: min(650px, 100%);\n    display: inline-flex;\n    grid-template-columns: none;\n    align-items: center;\n    justify-content: center;\n    gap: 9px;\n    margin-top: 40px;")) {
    $errors[] = 'Installer 欢迎页安全提示盒子必须使用 margin-top: 40px。';
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 全屏欢迎页回归测试通过。\n");
