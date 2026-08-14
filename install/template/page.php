<?php
declare(strict_types=1);

/**
 * AqTide Installer 页面。
 *
 * Installer 是一次性独立程序，因此这里使用普通 PHP 模板，
 * 不依赖尚未完成初始化的 AqTpl Application Runtime。
 */

$currentStep = $steps[$step] ?? $steps[1];
$allChecksPassed = aq_install_checks_passed($checks);
$installAssetVersion = $version . '-' . (string) (@filemtime($root . '/install/static/install.js') ?: 0);
$installFontsVersion = (string) (@filemtime($root . '/public/static/css/fonts/fonts.css') ?: 0);
$installThemeVersion = (string) max(
    @filemtime($root . '/public/static/css/theme/theme.css') ?: 0,
    @filemtime($root . '/public/static/js/theme/theme-boot.js') ?: 0,
    @filemtime($root . '/public/static/js/theme/theme-mode.js') ?: 0,
);
$installPublicAssetPrefix = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')) === realpath($root . '/public')
    ? '/static'
    : '/public/static';
$welcomeClockNow = new DateTimeImmutable('now');
$welcomeClockDay = (int) $welcomeClockNow->format('w');
$welcomeClockWeekdays = [
    'zh-CN' => ['星期日', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六'],
    'zh-TW' => ['星期日', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六'],
    'en-US' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
];
$welcomeClockWeekday = $welcomeClockWeekdays[$locale][$welcomeClockDay] ?? $welcomeClockWeekdays['zh-CN'][$welcomeClockDay];
$welcomeClockEnglishWeekday = $welcomeClockWeekdays['en-US'][$welcomeClockDay];
$welcomeClockWeekdayIndex = ['日', '一', '二', '三', '四', '五', '六'][$welcomeClockDay];
$welcomeClockTime = $welcomeClockNow->format('H:i:s');
$welcomeClockDate = $welcomeClockNow->format('Y-m-d');
$welcomeClockDateTime = $welcomeClockNow->format('Y-m-d\TH:i:s');

// $clang / $checklang / $dblang 已由 install/index.php 在入口作用域直接加载。
// 模板只负责读取，不再自行寻找或加载语言文件。
$licenseText = strtr($clang['license_document'] ?? '', ['{version}' => $version]);
$installerVersionText = strtr($clang['header_version'] ?? 'Installer {version}', ['{version}' => $version]);
$siteUrlDefault = aq_install_old('site_url', aq_install_detect_site_url());
$databaseSupport = aq_install_database_support();
$databaseDriver = aq_install_old('db_driver');
if (!in_array($databaseDriver, ['mysql', 'mariadb', 'pgsql'], true)) {
    $databaseDriver = '';
}
$redisEnabled = aq_install_old('redis_enabled') === '1';
$databaseDefaultPort = $databaseDriver === 'pgsql' ? '5432' : '3306';
$databaseIcons = [
    'mysql' => '<path d="M3.5 7.2c0-1.4 3.8-2.5 8.5-2.5s8.5 1.1 8.5 2.5-3.8 2.5-8.5 2.5S3.5 8.6 3.5 7.2Z"/><path d="M3.5 7.2V12c0 1.4 3.8 2.5 8.5 2.5s8.5-1.1 8.5-2.5V7.2"/><path d="M3.5 12v4.8c0 1.4 3.8 2.5 8.5 2.5s8.5-1.1 8.5-2.5V12"/>',
    'pgsql' => '<path d="m12 3 7.8 4.5v9L12 21l-7.8-4.5v-9z"/><circle cx="12" cy="8" r="1.4"/><circle cx="8.2" cy="15.2" r="1.4"/><circle cx="15.8" cy="15.2" r="1.4"/><path d="m12 9.4-3 4.5m3-4.5 3 4.5"/>',
    'mariadb' => '<path d="M4 15.5c3.2 0 4.2-7.2 8.2-7.2 2.4 0 3.8 1.4 5.8.8"/><path d="M4 19c4.4 0 4.2-4.6 8.2-4.6 1.8 0 3 .7 4.8.7"/><path d="m17.5 6.2.4 3.1-3 .3"/>',
];
$licenseRemaining = max(0, 10 - $licenseElapsed);
$licenseCountdownAria = $licenseReady
    ? $clang['license_read_complete']
    : strtr($clang['license_countdown'], ['{seconds}' => (string) $licenseRemaining]);
$licenseAccepted = aq_install_license_accepted();
$databaseSession = aq_install_database_session_source();
$siteSession = aq_install_site_session_source();
$databaseMode = aq_install_database_mode();
$existingInstallation = aq_install_existing_installation();

// ==================== 开始：安装阶段真实完成度 ====================
// 顶部轨道表达“走到哪一阶段”，不跟许可倒计时逐秒联动。
// 真正写库阶段使用独立的动态粒子事务轨道，不伪造安装百分比。
$progressStageTotal = 6;
$progressStageIndex = match (true) {
    $step <= 2 => 1,
    $step === 3 => 2,
    $step === 4 => 3,
    $step === 5 => 4,
    $step === 6 => 5,
    default => 6,
};
$installProgress = match ($progressStageIndex) {
    1 => 14,
    2 => 34,
    3 => $databaseDriver === '' ? 48 : 52,
    4 => 66,
    5 => 82,
    default => 94,
};

if ($step === 3) {
    $requiredRatio = $checkSummary['required_total'] > 0
        ? min(1.0, max(0.0, $checkSummary['required_passed'] / $checkSummary['required_total']))
        : 0.0;
    $installProgress = 22 + (int) round($requiredRatio * 24);
}

$installProgressState = match ($step) {
    2 => $clang[$licenseReady ? 'progress_license_confirm' : 'progress_license_reading'],
    3 => $allChecksPassed
        ? $clang['progress_environment_ready']
        : $clang['progress_environment_checking'] . ' ' . $checkSummary['required_passed'] . '/' . $checkSummary['required_total'],
    4 => $clang[$databaseDriver === '' ? 'progress_database_select' : 'progress_database_fill'],
    5 => $clang['progress_site_fill'],
    6 => $clang['progress_review'],
    7 => $clang['progress_installing'],
    default => $clang['progress_license_reading'],
};

$progressStageText = $clang['progress_stage']
    . ' ' . $progressStageIndex . '/' . $progressStageTotal;


$localeLabels = ['zh-CN' => '简体中文', 'zh-TW' => '繁體中文', 'en-US' => 'English'];
$localeMarks = ['zh-CN' => '简', 'zh-TW' => '繁', 'en-US' => 'EN'];
// ==================== 结束：安装阶段真实完成度 ====================
$groupIcons = [
    'runtime' => '<path d="M4 4.5h8v7H4z"/><path d="M6.2 13h3.6M8 11.5V13"/>',
    'required_extensions' => '<path d="M6.3 3.5h3.4v3h3v3.4h-3v3H6.3v-3h-3V6.5h3z"/>',
    'optional_extensions' => '<path d="m8 2 .9 3.1L12 6l-3.1.9L8 10l-.9-3.1L4 6l3.1-.9z"/><path d="m12.2 10.2.5 1.6 1.6.5-1.6.5-.5 1.6-.5-1.6-1.6-.5 1.6-.5z"/>',
    'system_files' => '<path d="M4 2.5h5l3 3v8H4z"/><path d="M9 2.5v3h3"/>',
    'core_files' => '<path d="m8 2.5 5 2.6-5 2.6-5-2.6z"/><path d="m3 8.2 5 2.6 5-2.6M3 11l5 2.5 5-2.5"/>',
    'module_files' => '<rect x="2.8" y="2.8" width="4.2" height="4.2" rx=".8"/><rect x="9" y="2.8" width="4.2" height="4.2" rx=".8"/><rect x="2.8" y="9" width="4.2" height="4.2" rx=".8"/><rect x="9" y="9" width="4.2" height="4.2" rx=".8"/>',
    'frontend_files' => '<path d="M3 4.5h10v7H3z"/><path d="M5.5 14.5h5M8 11.5v3"/><path d="m5.2 7.5 1.4 1.4 3-3"/>',
    'permissions' => '<path d="M5 7V5.5a3 3 0 0 1 6 0V7"/><rect x="3.5" y="7" width="9" height="6.5" rx="1.5"/>',
    'security' => '<path d="M8 2.5 12.5 4v3.5c0 2.8-1.8 4.8-4.5 6-2.7-1.2-4.5-3.2-4.5-6V4z"/><path d="m6.1 8 1.2 1.2 2.6-2.7"/>',
];
?>
<!doctype html>
<html class="no-js" lang="<?= aq_install_escape($locale) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex,nofollow">
    <title><?= $clang['title'] ?></title>
    <script src="/install/static/install-boot.js?v=<?= aq_install_escape($installAssetVersion) ?>"></script>
    <script src="<?= aq_install_escape($installPublicAssetPrefix) ?>/js/theme/theme-boot.js?v=<?= aq_install_escape($installThemeVersion) ?>"></script>
    <?php if ($step === 1 && !$installed): ?>
        <link rel="preload" href="<?= aq_install_escape($installPublicAssetPrefix) ?>/fonts/alibaba/iconfont.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="<?= aq_install_escape($installPublicAssetPrefix) ?>/fonts/pixel-lcd-7/Pixel-LCD-7.woff" as="font" type="font/woff" crossorigin>
    <?php endif; ?>
    <link rel="stylesheet" href="/install/static/install.css?v=<?= aq_install_escape($installAssetVersion) ?>">
    <link rel="stylesheet" href="<?= aq_install_escape($installPublicAssetPrefix) ?>/css/theme/theme.css?v=<?= aq_install_escape($installThemeVersion) ?>">
    <link rel="stylesheet" href="<?= aq_install_escape($installPublicAssetPrefix) ?>/css/fonts/fonts.css?v=<?= aq_install_escape($installFontsVersion) ?>">
</head>
<body data-step="<?= $step ?>">
    <div id="installer-root" data-installer-root data-step="<?= $step ?>" class="<?= $checkRefreshRequested ? 'is-check-refresh ' : '' ?><?= $step === 1 && !$installed ? 'welcome-fonts-pending' : '' ?>">
    <?php if ($step === 1 && !$installed): ?>
        <!-- ==================== 开始：安装欢迎页 ==================== -->
        <main class="welcome-page">
            <button
                class="theme-mode-toggle"
                type="button"
                data-theme-toggle
                data-label-dark="<?= aq_install_escape($clang['theme_toggle_to_dark']) ?>"
                data-label-light="<?= aq_install_escape($clang['theme_toggle_to_light']) ?>"
                aria-pressed="false"
                aria-label="<?= aq_install_escape($clang['theme_toggle_to_dark']) ?>"
                title="<?= aq_install_escape($clang['theme_toggle_to_dark']) ?>"
            >
                <svg class="theme-mode-toggle__sun" viewBox="0 0 20 20" aria-hidden="true">
                    <circle cx="10" cy="10" r="3.2"></circle>
                    <path d="M10 1.8v2M10 16.2v2M1.8 10h2M16.2 10h2M4.2 4.2l1.4 1.4M14.4 14.4l1.4 1.4M15.8 4.2l-1.4 1.4M5.6 14.4l-1.4 1.4"></path>
                </svg>
                <svg class="theme-mode-toggle__moon" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="M15.8 12.9A6.7 6.7 0 0 1 7.1 4.2 6.8 6.8 0 1 0 15.8 12.9Z"></path>
                </svg>
                <span class="sr-only" data-theme-toggle-label><?= $clang['theme_toggle_to_dark'] ?></span>
            </button>
            <details class="locale-menu locale-menu--welcome">
                <summary class="locale-menu__trigger" aria-label="<?= $clang['language'] ?>">
                    <span class="locale-menu__mark" aria-hidden="true"><?= aq_install_escape($localeMarks[$locale] ?? '简') ?></span>
                    <span><?= aq_install_escape($localeLabels[$locale] ?? '简体中文') ?></span>
                    <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.5 6 3.5 3.5L11.5 6"/></svg>
                </summary>
                <div class="locale-menu__panel" role="menu">
                    <?php foreach ($localeLabels as $localeCode => $localeLabel): ?>
                        <a class="locale-menu__option<?= $locale === $localeCode ? ' is-active' : '' ?>" role="menuitem" href="<?= aq_install_escape(aq_install_url(1, $localeCode)) ?>" <?= $locale === $localeCode ? 'aria-current="true"' : '' ?>>
                            <span class="locale-menu__mark" aria-hidden="true"><?= aq_install_escape($localeMarks[$localeCode]) ?></span>
                            <span><?= aq_install_escape($localeLabel) ?></span>
                            <?php if ($locale === $localeCode): ?><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.1 8.2 6.4 11.3 13 4.8"/></svg><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>

            <section class="welcome-shell" aria-labelledby="welcome-title">
                <!-- ==================== 开始：欢迎页主要介绍 ==================== -->
                <div class="welcome-copy">
                    <div class="welcome-identity">
                        <span class="welcome-brand" aria-hidden="true">A</span>
                        <div>
                            <strong>AqTide</strong>
                            <span><?= aq_install_escape($installerVersionText) ?></span>
                        </div>
                    </div>

                    <span class="welcome-kicker"><?= $clang['welcome_eyebrow'] ?></span>
                    <h1 id="welcome-title"><?= $clang['welcome_title'] ?></h1>
                    <p class="welcome-lead"><?= $clang['welcome_description'] ?></p>

                    <div class="welcome-actions">
                        <a class="button button--primary button--hero" href="<?= aq_install_escape(aq_install_url(2, $locale)) ?>">
                            <span><?= $clang['welcome_start'] ?></span>
                            <span class="button--hero__icon aq-iconfont icon-aixin" aria-hidden="true"></span>
                        </a>
                        <span class="welcome-duration">
                            <svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.5"/><path d="M8 5v3.4l2.2 1.3"/></svg>
                            <?= $clang['welcome_duration'] ?>
                        </span>
                    </div>

                    <div class="welcome-safety">
                        <span class="welcome-safety__icon" aria-hidden="true">
                            <svg viewBox="0 0 18 18"><path d="M9 2.4 14 4v4c0 3.2-2 5.5-5 6.8C6 13.5 4 11.2 4 8V4z"/><path d="m6.8 8.6 1.4 1.4 3.2-3.3"/></svg>
                        </span>
                        <div>
                            <strong><?= $clang['welcome_safety_title'] ?></strong>
                            <span><?= $clang['welcome_safety_description'] ?></span>
                        </div>
                    </div>

                    <section class="welcome-clock" data-welcome-clock aria-label="<?= aq_install_escape($clang['welcome_clock_label']) ?>">
                        <time class="welcome-clock__time" data-clock-time datetime="<?= aq_install_escape($welcomeClockDateTime) ?>"><?= aq_install_escape($welcomeClockTime) ?></time>
                        <div class="welcome-clock__meta">
                            <span data-clock-weekday><?= aq_install_escape($welcomeClockWeekday) ?></span>
                            <span class="welcome-clock__weekday-index" data-clock-weekday-index>(<?= aq_install_escape($welcomeClockWeekdayIndex) ?>)</span>
                            <span data-clock-weekday-en><?= aq_install_escape($welcomeClockEnglishWeekday) ?></span>
                        </div>
                        <time class="welcome-clock__date" data-clock-date datetime="<?= aq_install_escape($welcomeClockDate) ?>"><?= aq_install_escape($welcomeClockDate) ?></time>
                    </section>
                </div>
                <!-- ==================== 结束：欢迎页主要介绍 ==================== -->

                <!-- ==================== 开始：AqTide 能力介绍 ==================== -->
                <aside class="welcome-overview" aria-label="<?= $clang['welcome_overview_label'] ?>">
                    <div class="welcome-overview__heading">
                        <span><?= $clang['welcome_overview_label'] ?></span>
                        <strong><?= $clang['welcome_overview_title'] ?></strong>
                    </div>

                    <div class="welcome-capabilities">
                        <article class="welcome-capability">
                            <span class="welcome-capability__icon welcome-capability__icon--content" aria-hidden="true">
                                <svg viewBox="0 0 18 18"><path d="M4 3.2h7l3 3v8.6H4z"/><path d="M11 3.2v3h3M6.4 9h5.2M6.4 11.6h4"/></svg>
                            </span>
                            <div>
                                <strong><?= $clang['welcome_capabilities_content_title'] ?></strong>
                                <p><?= $clang['welcome_capabilities_content_description'] ?></p>
                            </div>
                        </article>

                        <article class="welcome-capability">
                            <span class="welcome-capability__icon welcome-capability__icon--community" aria-hidden="true">
                                <svg viewBox="0 0 18 18"><path d="M3.2 4.2h11.6v7.4H8l-3.6 2.6.8-2.6h-2z"/><path d="M6 7.1h6M6 9.3h4.2"/></svg>
                            </span>
                            <div>
                                <strong><?= $clang['welcome_capabilities_community_title'] ?></strong>
                                <p><?= $clang['welcome_capabilities_community_description'] ?></p>
                            </div>
                        </article>

                        <article class="welcome-capability">
                            <span class="welcome-capability__icon welcome-capability__icon--ai" aria-hidden="true">
                                <svg viewBox="0 0 18 18"><path d="m9 2.6 1 3.5 3.5 1L10 8.2 9 11.6 8 8.2 4.5 7.1l3.5-1z"/><path d="m13.6 11 .5 1.7 1.7.5-1.7.5-.5 1.7-.5-1.7-1.7-.5 1.7-.5z"/></svg>
                            </span>
                            <div>
                                <strong><?= $clang['welcome_capabilities_ai_title'] ?></strong>
                                <p><?= $clang['welcome_capabilities_ai_description'] ?></p>
                            </div>
                        </article>
                    </div>

                    <div class="welcome-overview__note">
                        <span class="status-dot status-dot--good" aria-hidden="true"></span>
                        <p><?= $clang['welcome_overview_hint'] ?></p>
                    </div>
                </aside>
                <!-- ==================== 结束：AqTide 能力介绍 ==================== -->

                <!-- ==================== 开始：欢迎页运行环境信息 ==================== -->
                <footer class="welcome-runtime" aria-label="<?= $clang['welcome_meta_label'] ?>">
                    <span>PHP <strong><?= aq_install_escape(PHP_VERSION) ?></strong></span>
                    <i aria-hidden="true"></i>
                    <span>AqTide <strong><?= aq_install_escape($version) ?></strong></span>
                    <i aria-hidden="true"></i>
                    <span><?= aq_install_escape(PHP_OS_FAMILY) ?></span>
                    <i aria-hidden="true"></i>
                    <span><?= $clang['welcome_footer_hint'] ?></span>
                </footer>
                <!-- ==================== 结束：欢迎页运行环境信息 ==================== -->
            </section>
        </main>
        <!-- ==================== 结束：安装欢迎页 ==================== -->
    <?php else: ?>
        <!-- ==================== 开始：Installer 正式向导外壳 ==================== -->
        <main class="install-app">
            <section class="install-shell install-shell--step-<?= $step ?>" aria-label="<?= $clang['header_shell_label'] ?>">
                <!-- ==================== 开始：顶部安装状态 ==================== -->
                <div class="install-main">
                    <header class="install-header">
                        <div class="install-header__bar">
                            <div class="brand">
                                <span class="brand__mark" aria-hidden="true">A</span>
                                <div class="brand__text">
                                    <strong>AqTide</strong>
                                    <span><?= aq_install_escape($installerVersionText) ?></span>
                                </div>
                                <span class="brand__wizard"><?= $clang['header_wizard_badge'] ?></span>
                            </div>

                            <details class="locale-menu">
                                <summary class="locale-menu__trigger" aria-label="<?= $clang['language'] ?>">
                                    <span class="locale-menu__mark" aria-hidden="true"><?= aq_install_escape($localeMarks[$locale] ?? '简') ?></span>
                                    <span><?= aq_install_escape($localeLabels[$locale] ?? '简体中文') ?></span>
                                    <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.5 6 3.5 3.5L11.5 6"/></svg>
                                </summary>
                                <div class="locale-menu__panel" role="menu">
                                    <?php foreach ($localeLabels as $localeCode => $localeLabel): ?>
                                        <a class="locale-menu__option<?= $locale === $localeCode ? ' is-active' : '' ?>" role="menuitem" href="<?= aq_install_escape(aq_install_url($step, $localeCode)) ?>" <?= $locale === $localeCode ? 'aria-current="true"' : '' ?>>
                                            <span class="locale-menu__mark" aria-hidden="true"><?= aq_install_escape($localeMarks[$localeCode]) ?></span>
                                            <span><?= aq_install_escape($localeLabel) ?></span>
                                            <?php if ($locale === $localeCode): ?><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.1 8.2 6.4 11.3 13 4.8"/></svg><?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        </div>

                        <!-- ==================== 开始：安装进度胶囊 ==================== -->
                        <section
                            class="install-progress"
                            data-install-progress
                            data-progress="<?= $installProgress ?>"
                            data-progress-step="<?= $step ?>"
                            aria-label="<?= $clang['progress_label'] ?>"
                        >
                            <div class="install-progress__meta">
                                <strong><?= aq_install_escape($currentStep['title']) ?></strong>
                                <span class="install-progress__state">
                                    <small><?= aq_install_escape($progressStageText) ?></small>
                                    <b data-progress-status><?= aq_install_escape($installProgressState) ?></b>
                                </span>
                            </div>
                            <div
                                class="install-progress__track"
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="<?= $installProgress ?>"
                                aria-valuetext="<?= aq_install_escape($installProgressState) ?>"
                            >
                                <span class="install-progress__fill" aria-hidden="true">
                                    <span class="install-progress__particles install-progress__particles--near"></span>
                                    <span class="install-progress__particles install-progress__particles--mid"></span>
                                    <span class="install-progress__particles install-progress__particles--far"></span>
                                    <span class="install-progress__shine"></span>
                                </span>
                                <span class="install-progress__thumb" aria-hidden="true"><i></i></span>
                            </div>
                            <?php if ($step === 3): ?>
                                <div class="install-progress__environment-summary" aria-label="<?= $checklang['summary_status'] ?>">
                                    <article>
                                        <span><?= $checklang['summary_required'] ?></span>
                                        <strong><?= $checkSummary['required_passed'] ?> / <?= $checkSummary['required_total'] ?></strong>
                                        <small class="<?= $checkSummary['failed'] === 0 ? 'status-good' : 'status-bad' ?>"><?= $checkSummary['failed'] === 0 ? $checklang['summary_all_passed'] : $checklang['summary_need_fix'] ?></small>
                                    </article>
                                    <article>
                                        <span><?= $checklang['summary_optional'] ?></span>
                                        <strong><?= $checkSummary['optional_enabled'] ?> / <?= $checkSummary['optional_total'] ?></strong>
                                        <small><?= $checklang['summary_optional_hint'] ?></small>
                                    </article>
                                    <article class="<?= $allChecksPassed ? 'is-ready' : 'is-blocked' ?>">
                                        <span><?= $checklang['summary_status'] ?></span>
                                        <strong><?= $allChecksPassed ? $checklang['summary_ready'] : $checklang['summary_blocked'] ?></strong>
                                        <small><?= $checklang['summary_status_hint'] ?></small>
                                    </article>
                                </div>
                            <?php endif; ?>
                        </section>
                        <!-- ==================== 结束：安装进度胶囊 ==================== -->
                    </header>
                    <!-- ==================== 结束：顶部安装状态 ==================== -->

                    <!-- ==================== 开始：Installer 主内容 ==================== -->
                    <div class="install-content" id="install-content">
                        <?php if ($error !== null && $step !== 2 && $step !== 4): ?>
                            <div class="notice notice--error<?= $step === 3 ? ' notice--environment-fallback' : '' ?>" role="alert">
                                <span class="notice__icon" aria-hidden="true">!</span>
                                <div>
                                    <strong><?= $clang['error_title'] ?></strong>
                                    <p><?= aq_install_escape($error) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($success !== null): ?>
                            <div class="notice notice--success" role="status">
                                <span class="notice__icon" aria-hidden="true">
                                    <svg viewBox="0 0 16 16"><path d="M3.1 8.2 6.4 11.3 13 4.8"/></svg>
                                </span>
                                <div>
                                    <strong><?= $clang['success_title'] ?></strong>
                                    <p><?= aq_install_escape($success) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($step === 2): ?>
                            <!-- ==================== 开始：独立许可协议页 ==================== -->
                            <div class="stage stage--license">
                                <div
                                    class="license-document"
                                    id="license-document"
                                    tabindex="0"
                                    role="region"
                                    aria-label="<?= $clang['license_reader_label'] ?>"
                                ><pre><?= aq_install_escape($licenseText) ?></pre></div>

                                <div class="license-toolbar">
                                    <span
                                        class="license-countdown<?= $licenseReady ? ' is-ready' : '' ?>"
                                        id="license-countdown"
                                        data-remaining="<?= $licenseRemaining ?>"
                                        aria-live="polite"
                                        aria-label="<?= $licenseCountdownAria ?>"
                                    >
                                        <span class="license-countdown__number" id="license-countdown-text" aria-hidden="true"><?= $licenseReady ? '' : $licenseRemaining ?></span>
                                        <span class="license-countdown__icon license-countdown__icon--ready" aria-hidden="true">
                                            <svg viewBox="0 0 16 16"><path d="M3.1 8.2 6.4 11.3 13 4.8"/></svg>
                                        </span>
                                    </span>
                                </div>

                                <form id="license-accept-form" method="post" action="<?= aq_install_escape(aq_install_web_base()) ?>">
                                    <input type="hidden" name="_token" value="<?= aq_install_escape($token) ?>">
                                    <input type="hidden" name="locale" value="<?= aq_install_escape($locale) ?>">
                                    <input type="hidden" name="action" value="accept_license">
                                </form>
                                <form id="license-reject-form" method="post" action="<?= aq_install_escape(aq_install_web_base()) ?>">
                                    <input type="hidden" name="_token" value="<?= aq_install_escape($token) ?>">
                                    <input type="hidden" name="locale" value="<?= aq_install_escape($locale) ?>">
                                    <input type="hidden" name="action" value="reject_license">
                                </form>
                            </div>
                            <!-- ==================== 结束：独立许可协议页 ==================== -->

                        <?php elseif ($step === 3): ?>
                            <!-- ==================== 开始：画廊卡片环境检测 ==================== -->
                            <div class="stage stage--checks">
                                <!-- 环境检测仅保留顶部统一进度条；检测结果直接进入分类卡片，避免重复进度组件。 -->

                                <div class="check-gallery">
                                    <?php foreach ($checks as $groupKey => $group): ?>
                                        <?php
                                        $groupRows = $group['rows'];
                                        $groupFailed = 0;
                                        $groupPassed = 0;
                                        foreach ($groupRows as $row) {
                                            if ($row['ok']) {
                                                $groupPassed++;
                                            } elseif ($row['required']) {
                                                $groupFailed++;
                                            }
                                        }
                                        ?>
                                        <details class="check-card <?= $groupFailed === 0 ? 'is-good' : 'is-bad' ?>">
                                            <summary>
                                                <span class="check-card__icon" aria-hidden="true">
                                                    <svg viewBox="0 0 16 16"><?= $groupIcons[$groupKey] ?? $groupIcons['runtime'] ?></svg>
                                                </span>
                                                <span class="check-card__heading">
                                                    <strong><?= aq_install_escape($group['title']) ?></strong>
                                                    <small><?= aq_install_escape($group['description']) ?></small>
                                                </span>
                                                <span class="check-card__count"><?= $groupPassed ?>/<?= count($groupRows) ?></span>
                                                <span class="check-card__chevron" aria-hidden="true">
                                                    <svg viewBox="0 0 16 16"><path d="m4.5 6 3.5 3.5L11.5 6"/></svg>
                                                </span>
                                            </summary>

                                            <div class="check-card__body">
                                                <?php foreach ($groupRows as $row): ?>
                                                    <article class="check-item <?= $row['ok'] ? 'is-good' : ($row['required'] ? 'is-bad' : 'is-warn') ?>">
                                                        <span class="check-item__state" aria-hidden="true">
                                                            <?php if ($row['ok']): ?>
                                                                <svg viewBox="0 0 16 16"><path d="M3.1 8.2 6.4 11.3 13 4.8"/></svg>
                                                            <?php else: ?>
                                                                !
                                                            <?php endif; ?>
                                                        </span>
                                                        <div class="check-item__copy">
                                                            <strong><?= aq_install_escape($row['name']) ?></strong>
                                                            <span><?= aq_install_escape($row['current']) ?></span>
                                                            <small><?= aq_install_escape($row['expected']) ?></small>
                                                        </div>
                                                        <span class="requirement-tag <?= $row['required'] ? 'requirement-tag--required' : 'requirement-tag--optional' ?>">
                                                            <?= $row['required'] ? $checklang['required'] : $checklang['optional'] ?>
                                                        </span>
                                                    </article>
                                                <?php endforeach; ?>
                                            </div>
                                        </details>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <!-- ==================== 结束：画廊卡片环境检测 ==================== -->

                        <?php elseif ($step === 4): ?>
                            <!-- ==================== 开始：数据库配置 ==================== -->
                            <form id="database-form" class="stage stage--configure" method="post" action="<?= aq_install_escape(aq_install_web_base()) ?>" novalidate>
                                <input type="hidden" name="_token" value="<?= aq_install_escape($token) ?>">
                                <input type="hidden" name="locale" value="<?= aq_install_escape($locale) ?>">
                                <input type="hidden" name="action" value="save_database">
                                <input type="hidden" name="install_mode" id="database-install-mode" value="fresh">
                                <input type="hidden" name="reinstall_confirm" id="database-reinstall-confirm" value="0">

                                <div class="database-configurator<?= $databaseDriver !== '' ? ' has-selection is-configuring' : '' ?>" data-database-configurator data-initial-driver="<?= aq_install_escape($databaseDriver) ?>">
                                    <section class="database-choice" data-database-choice>
                                        <div class="database-choice__heading">
                                            <h2><?= $dblang['choice_title'] ?></h2>
                                            <p><?= $dblang['choice_description'] ?></p>
                                        </div>

                                        <div class="database-choice-grid database-choice-grid--primary">
                                            <?php foreach ([
                                                'mysql' => 'MySQL',
                                                'pgsql' => 'PostgreSQL',
                                                'mariadb' => 'MariaDB',
                                            ] as $driverKey => $driverName): ?>
                                                <label class="database-choice-card<?= !$databaseSupport[$driverKey] ? ' is-unavailable' : '' ?>">
                                                    <input type="radio" name="db_driver" value="<?= aq_install_escape($driverKey) ?>" required <?= $databaseDriver === $driverKey ? 'checked' : '' ?> <?= $databaseSupport[$driverKey] ? '' : 'disabled' ?>>
                                                    <span class="database-choice-card__top">
                                                        <span class="database-choice-card__mark database-choice-card__mark--<?= aq_install_escape($driverKey) ?>">
                                                            <svg class="database-choice-card__icon" viewBox="0 0 24 24" aria-hidden="true"><?= $databaseIcons[$driverKey] ?? '' ?></svg>
                                                        </span>
                                                        <?php if ($driverKey === 'mysql'): ?><span class="database-choice-card__recommend database-choice-card__recommend--primary"><?= $dblang['choice_recommended'] ?></span><?php endif; ?>
                                                    </span>
                                                    <strong><?= aq_install_escape($driverName) ?></strong>
                                                    <small><?= $dblang['choice_' . $driverKey] ?? '' ?></small>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>

                                        <div class="database-choice__redis">
                                            <label class="database-choice-card database-choice-card--optional<?= !$databaseSupport['redis'] ? ' is-unavailable' : '' ?>">
                                                <input type="checkbox" name="redis_enabled" value="1" <?= $redisEnabled ? 'checked' : '' ?> <?= $databaseSupport['redis'] ? '' : 'disabled' ?>>
                                                <span class="database-choice-card__top">
                                                    <span class="database-choice-card__mark database-choice-card__mark--redis">
                                                        <svg class="database-choice-card__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m13.2 2.8-7 10h5l-1 8.4 6.8-10h-4.8z"/></svg>
                                                    </span>
                                                    <span class="database-choice-card__recommend database-choice-card__recommend--redis"><?= $dblang['choice_redis_recommended'] ?></span>
                                                </span>
                                                <strong><?= $dblang['redis_title'] ?></strong>
                                                <small><?= $dblang['choice_redis'] ?></small>
                                            </label>
                                        </div>
                                    </section>

                                    <div class="database-details" data-database-details>
                                        <section class="form-section form-section--database">
                                            <div class="form-section__heading">
                                                <div>
                                                    <span class="section-number">02</span>
                                                    <h2><?= $dblang['database_section_title'] ?></h2>
                                                    <p><?= $dblang['database_section_description'] ?></p>
                                                </div>
                                            </div>

                                            <div class="database-selected" data-database-selected aria-live="polite"><?= $databaseDriver !== '' ? aq_install_escape(['mysql' => 'MySQL', 'pgsql' => 'PostgreSQL', 'mariadb' => 'MariaDB'][$databaseDriver] ?? $databaseDriver) : '' ?></div>

                                            <div class="field-list field-list--single">
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= $dblang['fields_host'] ?></span>
                                                    <span class="field-row__control"><input name="db_host" value="<?= aq_install_escape(aq_install_old('db_host', '127.0.0.1')) ?>" autocomplete="off" required><small><?= $dblang['hints_host'] ?></small></span>
                                                </label>
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= $dblang['fields_port'] ?></span>
                                                    <span class="field-row__control"><input name="db_port" type="number" min="1" max="65535" value="<?= aq_install_escape(aq_install_old('db_port', $databaseDefaultPort)) ?>" required data-database-port></span>
                                                </label>
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= $dblang['fields_name'] ?></span>
                                                    <span class="field-row__control"><input name="db_name" value="<?= aq_install_escape(aq_install_old('db_name')) ?>" autocomplete="off" required><small><?= $dblang['hints_name'] ?></small></span>
                                                </label>
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= $dblang['fields_user'] ?></span>
                                                    <span class="field-row__control"><input name="db_user" value="<?= aq_install_escape(aq_install_old('db_user')) ?>" autocomplete="username" required></span>
                                                </label>
                                                <div class="field-row">
                                                    <label class="field-row__label" for="database-password"><?= $dblang['fields_password'] ?></label>
                                                    <span class="field-row__control">
                                                        <span class="password-input-wrap">
                                                            <input id="database-password" name="db_password" type="password" autocomplete="current-password">
                                                            <button class="password-visibility-toggle" type="button" data-password-toggle aria-pressed="false"
                                                                data-show-label="<?= $dblang['password_visibility_show'] ?>"
                                                                data-hide-label="<?= $dblang['password_visibility_hide'] ?>"
                                                                aria-label="<?= $dblang['password_visibility_show'] ?>">
                                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-5.5 9.5-5.5S21.5 12 21.5 12 18.1 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/><path class="password-visibility-toggle__slash" d="M5 4.7 19 19.3"/></svg>
                                                            </button>
                                                        </span>
                                                    </span>
                                                </div>
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= $dblang['fields_prefix'] ?></span>
                                                    <span class="field-row__control"><input name="db_prefix" value="<?= aq_install_escape(aq_install_old('db_prefix', 'aq_')) ?>" maxlength="32" required></span>
                                                </label>
                                            </div>

                                            <div class="redis-config<?= $redisEnabled ? ' is-enabled' : '' ?>" data-redis-config>
                                                <div class="redis-config__heading">
                                                    <div>
                                                        <span><?= $dblang['redis_title'] ?></span>
                                                        <strong><?= $dblang['redis_description'] ?></strong>
                                                    </div>
                                                    <span class="database-choice-card__state"><?= $dblang['choice_optional'] ?></span>
                                                </div>
                                                <div class="field-list field-list--single">
                                                    <label class="field-row"><span class="field-row__label"><?= $dblang['fields_redis_host'] ?></span><span class="field-row__control"><input name="redis_host" value="<?= aq_install_escape(aq_install_old('redis_host', '127.0.0.1')) ?>" autocomplete="off"></span></label>
                                                    <label class="field-row"><span class="field-row__label"><?= $dblang['fields_redis_port'] ?></span><span class="field-row__control"><input name="redis_port" type="number" min="1" max="65535" value="<?= aq_install_escape(aq_install_old('redis_port', '6379')) ?>"></span></label>
                                                    <label class="field-row"><span class="field-row__label"><?= $dblang['fields_redis_database'] ?></span><span class="field-row__control"><input name="redis_database" type="number" min="0" max="15" value="<?= aq_install_escape(aq_install_old('redis_database', '0')) ?>"></span></label>
                                                    <label class="field-row"><span class="field-row__label"><?= $dblang['fields_redis_prefix'] ?></span><span class="field-row__control"><input name="redis_prefix" value="<?= aq_install_escape(aq_install_old('redis_prefix', 'aqtide:')) ?>" maxlength="64"></span></label>
                                                    <div class="field-row"><label class="field-row__label" for="redis-password"><?= $dblang['fields_redis_password'] ?></label><span class="field-row__control"><span class="password-input-wrap"><input id="redis-password" name="redis_password" type="password" autocomplete="current-password"><button class="password-visibility-toggle" type="button" data-password-toggle aria-pressed="false" data-show-label="<?= $dblang['password_visibility_show'] ?>" data-hide-label="<?= $dblang['password_visibility_hide'] ?>" aria-label="<?= $dblang['password_visibility_show'] ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-5.5 9.5-5.5S21.5 12 21.5 12 18.1 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/><path class="password-visibility-toggle__slash" d="M5 4.7 19 19.3"/></svg></button></span></span></div>
                                                </div>
                                            </div>

                                        </section>
                                    </div>
                                </div>
                            </form>
                            <div class="install-confirm-modal database-test-modal" id="database-test-modal" hidden aria-hidden="true">
                                <div class="install-confirm-modal__backdrop" data-database-modal-close></div>
                                <section class="install-confirm-modal__panel database-test-modal__panel" role="dialog" aria-modal="true" aria-labelledby="database-test-title">
                                    <div class="database-test-modal__heading">
                                        <span class="database-test-modal__icon" data-database-modal-icon aria-hidden="true">i</span>
                                        <div>
                                            <span class="eyebrow"><?= $dblang['test_result_eyebrow'] ?></span>
                                            <h2 id="database-test-title"><?= $dblang['test_result_title'] ?></h2>
                                        </div>
                                    </div>
                                    <div class="connection-result" id="database-result" hidden aria-live="polite"></div>
                                    <div class="install-confirm-modal__actions">
                                        <button class="button button--ghost" type="button" data-database-modal-close><?= $dblang['test_result_close'] ?></button>
                                    </div>
                                </section>
                            </div>
                            <!-- ==================== 结束：数据库配置 ==================== -->

                        <?php elseif ($step === 5): ?>
                            <!-- ==================== 开始：站点与管理员配置 ==================== -->
                            <form id="site-form" class="stage stage--site" method="post" action="<?= aq_install_escape(aq_install_web_base()) ?>" novalidate>
                                <input type="hidden" name="_token" value="<?= aq_install_escape($token) ?>">
                                <input type="hidden" name="locale" value="<?= aq_install_escape($locale) ?>">
                                <input type="hidden" name="action" value="save_site">

                                <section class="form-section form-section--stacked">
                                    <div class="form-section__heading"><div><span class="section-number">01</span><h2><?= $dblang['site_section_title'] ?></h2><p><?= $dblang['site_section_description'] ?></p></div></div>
                                    <div class="field-list field-list--single">
                                        <label class="field-row"><span class="field-row__label"><?= $dblang['fields_site_name'] ?></span><span class="field-row__control"><input name="site_name" value="<?= aq_install_escape(aq_install_old('site_name', 'AqTide')) ?>" maxlength="120" required></span></label>
                                        <label class="field-row"><span class="field-row__label"><?= $dblang['fields_site_url'] ?></span><span class="field-row__control"><input name="site_url" type="url" value="<?= aq_install_escape($siteUrlDefault) ?>" required></span></label>
                                    </div>
                                </section>

                                <section class="form-section form-section--stacked">
                                    <div class="form-section__heading"><div><span class="section-number">02</span><h2><?= $dblang['admin_section_title'] ?></h2><p><?= $dblang['admin_section_description'] ?></p></div></div>
                                    <div class="field-list field-list--single">
                                        <label class="field-row">
                                            <span class="field-row__label"><?= $dblang['fields_admin_user'] ?></span>
                                            <span class="field-row__control">
                                                <input name="admin_user" value="<?= aq_install_escape(aq_install_old('admin_user')) ?>" minlength="1" maxlength="64" autocomplete="username" required>
                                                <small><?= $dblang['hints_admin_user'] ?></small>
                                            </span>
                                        </label>
                                        <label class="field-row"><span class="field-row__label"><?= $dblang['fields_admin_email'] ?></span><span class="field-row__control"><input name="admin_email" type="email" value="<?= aq_install_escape(aq_install_old('admin_email')) ?>" autocomplete="email" required></span></label>
                                        <div class="field-row field-row--password">
                                            <label class="field-row__label" for="admin-password"><?= $dblang['fields_admin_password'] ?></label>
                                            <span class="field-row__control">
                                                <span class="password-input-wrap">
                                                    <input id="admin-password" name="admin_password" type="password" minlength="8" maxlength="128" autocomplete="new-password" data-password-strength-input required>
                                                    <button class="password-visibility-toggle" type="button" data-password-toggle aria-pressed="false"
                                                        data-show-label="<?= $dblang['password_visibility_show'] ?>"
                                                        data-hide-label="<?= $dblang['password_visibility_hide'] ?>"
                                                        aria-label="<?= $dblang['password_visibility_show'] ?>">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-5.5 9.5-5.5S21.5 12 21.5 12 18.1 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/><path class="password-visibility-toggle__slash" d="M5 4.7 19 19.3"/></svg>
                                                    </button>
                                                </span>
                                                <span class="password-strength-slot" aria-hidden="true">
                                                    <span class="password-strength" data-password-strength
                                                        data-label-empty="<?= $dblang['password_strength_empty'] ?>"
                                                        data-label-weak="<?= $dblang['password_strength_message_weak'] ?>"
                                                        data-label-fair="<?= $dblang['password_strength_message_fair'] ?>"
                                                        data-label-strong="<?= $dblang['password_strength_message_strong'] ?>"
                                                        data-label-very-strong="<?= $dblang['password_strength_message_very_strong'] ?>"
                                                        data-hint-short="<?= $dblang['password_strength_short'] ?>"
                                                        data-hint-mix="<?= $dblang['password_strength_mix'] ?>"
                                                        data-hint-good="<?= $dblang['password_strength_good'] ?>"
                                                        data-message-empty="<?= $dblang['password_strength_message_empty'] ?>"
                                                        data-message-weak="<?= $dblang['password_strength_message_weak'] ?>"
                                                        data-message-fair="<?= $dblang['password_strength_message_fair'] ?>"
                                                        data-message-strong="<?= $dblang['password_strength_message_strong'] ?>"
                                                        data-message-very-strong="<?= $dblang['password_strength_message_very_strong'] ?>"
                                                        aria-live="polite">
                                                        <span class="password-strength__track" role="progressbar" aria-label="<?= $dblang['password_strength_label'] ?>" aria-valuemin="0" aria-valuemax="4" aria-valuenow="0"><i></i><i></i><i></i><i></i></span>
                                                        <span class="password-strength__message">
                                                            <span class="password-strength__icon" data-password-strength-icon aria-hidden="true">
                                                                <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="9"/><circle cx="9" cy="10" r="1"/><circle cx="15" cy="10" r="1"/><path class="password-face__mouth password-face__mouth--weak" d="M8 16c2.2-2.2 5.8-2.2 8 0"/><path class="password-face__mouth password-face__mouth--fair" d="M8.5 15h7"/><path class="password-face__mouth password-face__mouth--strong" d="M8 14c2.2 2.6 5.8 2.6 8 0"/></svg>
                                                            </span>
                                                            <strong data-password-strength-label><?= $dblang['password_strength_empty'] ?></strong>
                                                        </span>
                                                        <small data-password-strength-hint><?= $dblang['hints_admin_password'] ?></small>
                                                    </span>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="field-row field-row--password-confirm">
                                            <label class="field-row__label" for="admin-password-confirm"><?= $dblang['fields_admin_password_confirm'] ?></label>
                                            <span class="field-row__control">
                                                <span class="password-input-wrap">
                                                    <input id="admin-password-confirm" name="admin_password_confirm" type="password" minlength="8" maxlength="128" autocomplete="new-password" data-password-confirm-input required>
                                                    <button class="password-visibility-toggle" type="button" data-password-toggle aria-pressed="false"
                                                        data-show-label="<?= $dblang['password_visibility_show'] ?>"
                                                        data-hide-label="<?= $dblang['password_visibility_hide'] ?>"
                                                        aria-label="<?= $dblang['password_visibility_show'] ?>">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-5.5 9.5-5.5S21.5 12 21.5 12 18.1 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/><path class="password-visibility-toggle__slash" d="M5 4.7 19 19.3"/></svg>
                                                    </button>
                                                </span>
                                                <small class="password-confirm-status" data-password-confirm-status
                                                    data-match="<?= $dblang['password_strength_match'] ?>"
                                                    data-mismatch="<?= $dblang['password_strength_mismatch'] ?>"
                                                    aria-live="polite"><?= $dblang['hints_admin_password_confirm'] ?></small>
                                            </span>
                                        </div>
                                    </div>
                                </section>
                            </form>
                            <!-- ==================== 结束：站点与管理员配置 ==================== -->

                        <?php elseif ($step === 6): ?>
                            <!-- ==================== 开始：安装信息复核 ==================== -->
                            <?php
                            $reviewDriver = (string) ($databaseSession['db_driver'] ?? '');
                            $reviewDriverLabel = ['mysql' => 'MySQL', 'mariadb' => 'MariaDB', 'pgsql' => 'PostgreSQL'][$reviewDriver] ?? $reviewDriver;
                            $isRecoverMode = $databaseMode === 'recover';
                            $isReinstallMode = $databaseMode === 'reinstall';
                            $reviewSiteName = $isRecoverMode
                                ? (string) ($existingInstallation['site_name'] ?? '')
                                : (string) ($siteSession['site_name'] ?? '');
                            $reviewSiteUrl = $isRecoverMode
                                ? (string) ($existingInstallation['site_url'] ?? '')
                                : (string) ($siteSession['site_url'] ?? '');
                            ?>
                            <div class="stage stage--review">
                                <div class="review-stack">
                                    <?php if ($isRecoverMode): ?>
                                    <section class="review-card review-card--recovery">
                                        <div class="review-card__heading"><span>01</span><strong><?= $dblang['review_recovery'] ?></strong></div>
                                        <dl class="review-list">
                                            <div><dt><?= $dblang['review_current_version'] ?></dt><dd><?= aq_install_escape((string) ($existingInstallation['version'] ?? '-')) ?></dd></div>
                                            <div><dt><?= $dblang['review_target_version'] ?></dt><dd><?= aq_install_escape($version) ?></dd></div>
                                            <div><dt><?= $dblang['fields_site_name'] ?></dt><dd><?= aq_install_escape($reviewSiteName !== '' ? $reviewSiteName : '-') ?></dd></div>
                                            <div><dt><?= $dblang['fields_site_url'] ?></dt><dd><?= aq_install_escape($reviewSiteUrl !== '' ? $reviewSiteUrl : '-') ?></dd></div>
                                            <div><dt><?= $dblang['review_table_count'] ?></dt><dd><?= (int) ($existingInstallation['table_count'] ?? 0) ?></dd></div>
                                        </dl>
                                        <p class="review-security-note"><?= $dblang['review_recover_preserve'] ?></p>
                                    </section>
                                    <?php endif; ?>

                                    <section class="review-card">
                                        <div class="review-card__heading"><span><?= $isRecoverMode ? '02' : '01' ?></span><strong><?= $dblang['review_database'] ?></strong></div>
                                        <dl class="review-list">
                                            <div><dt><?= $dblang['review_driver'] ?></dt><dd><?= aq_install_escape($reviewDriverLabel) ?></dd></div>
                                            <div><dt><?= $dblang['fields_host'] ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_host'] ?? '')) ?></dd></div>
                                            <div><dt><?= $dblang['fields_port'] ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_port'] ?? '')) ?></dd></div>
                                            <div><dt><?= $dblang['fields_name'] ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_name'] ?? '')) ?></dd></div>
                                            <div><dt><?= $dblang['fields_user'] ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_user'] ?? '')) ?></dd></div>
                                            <div><dt><?= $dblang['fields_prefix'] ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_prefix'] ?? '')) ?></dd></div>
                                            <div><dt>Redis</dt><dd><?= (($databaseSession['redis_enabled'] ?? '') === '1') ? $dblang['review_enabled'] : $dblang['review_disabled'] ?></dd></div>
                                        </dl>
                                    </section>

                                    <?php if (!$isRecoverMode): ?>
                                    <section class="review-card">
                                        <div class="review-card__heading"><span>02</span><strong><?= $dblang['review_site_admin'] ?></strong></div>
                                        <dl class="review-list">
                                            <div><dt><?= $dblang['fields_site_name'] ?></dt><dd><?= aq_install_escape((string) ($siteSession['site_name'] ?? '')) ?></dd></div>
                                            <div><dt><?= $dblang['fields_site_url'] ?></dt><dd><?= aq_install_escape((string) ($siteSession['site_url'] ?? '')) ?></dd></div>
                                            <div><dt><?= $dblang['fields_admin_user'] ?></dt><dd><?= aq_install_escape((string) ($siteSession['admin_user'] ?? '')) ?></dd></div>
                                            <div><dt><?= $dblang['fields_admin_email'] ?></dt><dd><?= aq_install_escape((string) ($siteSession['admin_email'] ?? '')) ?></dd></div>
                                        </dl>
                                        <p class="review-security-note"><?= $dblang['review_password_hidden'] ?></p>
                                    </section>
                                    <?php endif; ?>
                                </div>

                            </div>

                            <form id="review-confirm-form" method="post" action="<?= aq_install_escape(aq_install_web_base()) ?>">
                                <input type="hidden" name="_token" value="<?= aq_install_escape($token) ?>">
                                <input type="hidden" name="locale" value="<?= aq_install_escape($locale) ?>">
                                <input type="hidden" name="action" value="confirm_install">
                            </form>

                            <div class="install-confirm-modal" id="install-confirm-modal" hidden aria-hidden="true">
                                <div class="install-confirm-modal__backdrop" data-modal-close></div>
                                <section class="install-confirm-modal__panel" role="dialog" aria-modal="true" aria-labelledby="install-confirm-title">
                                    <span class="install-confirm-modal__icon" aria-hidden="true">A</span>
                                    <h2 id="install-confirm-title"><?= $dblang[$isRecoverMode ? 'confirm_recover_title' : ($isReinstallMode ? 'confirm_reinstall_title' : 'confirm_title')] ?></h2>
                                    <p><?= $dblang[$isRecoverMode ? 'confirm_recover_description' : ($isReinstallMode ? 'confirm_reinstall_description' : 'confirm_description')] ?></p>
                                    <div class="install-confirm-modal__actions">
                                        <button class="button button--ghost" type="button" data-modal-close><?= $dblang['confirm_cancel'] ?></button>
                                        <button class="button button--primary" type="submit" form="review-confirm-form"><?= $dblang[$isRecoverMode ? 'confirm_recover_install' : ($isReinstallMode ? 'confirm_reinstall_install' : 'confirm_install')] ?></button>
                                    </div>
                                </section>
                            </div>
                            <!-- ==================== 结束：安装信息复核 ==================== -->

                        <?php elseif ($step === 7): ?>
                            <!-- ==================== 开始：正式安装事务 ==================== -->
                            <div class="stage stage--installing" data-final-install-stage>
                                <section class="install-transaction" id="install-transaction" aria-live="polite">
                                    <span class="eyebrow"><?= $dblang['install_stage_eyebrow'] ?></span>
                                    <h1><?= $dblang['install_stage_title'] ?></h1>
                                    <div class="transaction-progress-panel">
                                        <div class="transaction-progress__percent" data-transaction-percent aria-live="polite">1%</div>
                                        <div class="transaction-progress is-running" data-transaction-progress role="progressbar" aria-label="<?= $dblang['install_stage_progress_label'] ?>" aria-valuemin="1" aria-valuemax="100" aria-valuenow="1">
                                            <span class="transaction-progress__fill">
                                                <span class="transaction-progress__particles transaction-progress__particles--near"></span>
                                                <span class="transaction-progress__particles transaction-progress__particles--mid"></span>
                                                <span class="transaction-progress__shine"></span>
                                            </span>
                                            <span class="transaction-progress__thumb" aria-hidden="true"><i></i></span>
                                            <span class="transaction-progress__table-badge" data-transaction-table-badge hidden aria-live="polite">
                                                <span class="transaction-progress__table-check" aria-hidden="true">✓</span>
                                                <span data-transaction-table-name></span>
                                            </span>
                                        </div>
                                        <div class="transaction-progress__cheer"><?= $dblang['install_stage_progress_cheer'] ?></div>
                                        <p class="transaction-progress__status" id="install-transaction-status"><?= $dblang['install_stage_description'] ?></p>
                                    </div>
                                    <div class="install-transaction__security"><?= $dblang['install_stage_security'] ?></div>
                                    <div class="transaction-activity" data-transaction-activity>
                                        <div class="transaction-activity__heading">
                                            <strong><?= $dblang['install_stage_activity_title'] ?></strong>
                                            <span data-transaction-task-count>0 <?= $dblang['install_stage_activity_unit'] ?></span>
                                        </div>
                                        <ol class="transaction-activity__list" data-transaction-tasks></ol>
                                    </div>
                                </section>

                                <section class="installation-finish" id="installation-finish" hidden>
                                    <span class="installation-finish__mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12.5 4.2 4.2L19 7"/></svg></span>
                                    <span class="eyebrow"><?= $clang['finish_eyebrow'] ?></span>
                                    <h1><?= $clang['finish_title'] ?></h1>
                                    <p><?= $clang['finish_description'] ?></p>
                                    <div class="installation-finish__reminder"><?= $clang['finish_delete_description'] ?></div>
                                    <div class="installation-finish__actions">
                                        <a class="button button--secondary" href="/"><?= $clang['finish_enter_home'] ?></a>
                                        <a class="button button--primary" data-installation-admin href="<?= aq_install_escape(aq_install_admin_url()) ?>"><?= $clang['finish_enter_admin'] ?></a>
                                        <button class="button button--ghost" id="delete-installer" type="button"><?= $clang['finish_delete_installer'] ?></button>
                                    </div>
                                    <p class="installation-finish__cleanup-status" id="installer-cleanup-status" hidden></p>
                                </section>

                                <div class="install-confirm-modal install-delete-modal" id="delete-install-modal" hidden aria-hidden="true">
                                    <div class="install-confirm-modal__backdrop" data-delete-modal-close></div>
                                    <section class="install-confirm-modal__panel" role="dialog" aria-modal="true" aria-labelledby="delete-install-title">
                                        <span class="install-confirm-modal__icon" aria-hidden="true">!</span>
                                        <h2 id="delete-install-title"><?= $clang['finish_delete_title'] ?></h2>
                                        <p><?= $clang['finish_delete_description'] ?></p>
                                        <div class="install-confirm-modal__actions">
                                            <button class="button button--ghost" type="button" data-delete-modal-close><?= $clang['finish_delete_cancel'] ?></button>
                                            <button class="button button--primary" id="confirm-delete-installer" type="button"><?= $clang['finish_delete_confirm'] ?></button>
                                        </div>
                                    </section>
                                </div>

                                <form id="final-install-form" method="post" action="<?= aq_install_escape(aq_install_setup_config_url($locale)) ?>">
                                    <input type="hidden" name="_token" value="<?= aq_install_escape($token) ?>">
                                    <input type="hidden" name="locale" value="<?= aq_install_escape($locale) ?>">
                                    <input type="hidden" name="action" value="install">
                                    <input type="hidden" name="transaction_token" value="<?= aq_install_escape(aq_install_transaction_token()) ?>">
                                </form>
                            </div>
                            <!-- ==================== 结束：正式安装事务 ==================== -->

                        <?php endif; ?>
                    </div>

                    <!-- ==================== 开始：固定底部操作区 ==================== -->
                    <?php if ($step !== 7): ?>
                    <footer class="install-actions">
                        <div class="install-actions__left">
                            <?php if ($step === 2): ?>
                                <button class="button button--ghost" type="submit" form="license-reject-form"><?= $clang['license_reject'] ?></button>
                            <?php elseif ($step === 3): ?>
                                <a class="button button--ghost" href="<?= aq_install_escape(aq_install_url(2, $locale)) ?>"><?= $clang['previous'] ?></a>
                            <?php elseif ($step === 4): ?>
                                <a class="button button--ghost" href="<?= aq_install_escape(aq_install_url(3, $locale)) ?>"><?= $clang['previous'] ?></a>
                            <?php elseif ($step === 5): ?>
                                <a class="button button--ghost" href="<?= aq_install_escape(aq_install_url(4, $locale)) ?>"><?= $clang['previous'] ?></a>
                            <?php elseif ($step === 6): ?>
                                <a class="button button--ghost" href="<?= aq_install_escape(aq_install_url(5, $locale)) ?>"><?= $clang['previous'] ?></a>
                            <?php endif; ?>
                        </div>

                        <div class="install-actions__hint">
                            <?php if ($step === 2): ?>
                                <span class="status-dot <?= $licenseReady ? 'status-dot--good' : 'status-dot--neutral' ?>" id="license-footer-dot"></span>
                                <span id="license-footer-hint"><?= $licenseReady ? $clang['license_footer_ready'] : $clang['license_footer_wait'] ?></span>
                            <?php elseif ($step === 3): ?>
                                <?php if ($allChecksPassed): ?>
                                    <span class="status-dot status-dot--good"></span>
                                    <?= $checklang['footer_ready'] ?>
                                <?php endif; ?>
                            <?php elseif ($step === 4): ?>
                                <span class="status-dot status-dot--neutral"></span><?= $dblang['footer_database'] ?>
                            <?php elseif ($step === 5): ?>
                                <span class="status-dot status-dot--neutral"></span><?= $dblang['footer_site'] ?>
                            <?php elseif ($step === 6): ?>
                                <span class="status-dot status-dot--good"></span><?= $dblang['footer_review'] ?>
                            <?php endif; ?>
                        </div>

                        <div class="install-actions__right">
                            <?php if ($step === 2): ?>
                                <?php if ($error !== null): ?>
                                    <span class="license-action-alert" role="alert">
                                        <span class="license-action-alert__icon" aria-hidden="true">!</span>
                                        <span><?= aq_install_escape($error) ?></span>
                                    </span>
                                <?php endif; ?>
                                <label class="license-confirmation<?= $licenseReady ? '' : ' is-disabled' ?>" id="license-confirmation" for="license-agreement-confirm">
                                    <input id="license-agreement-confirm" type="checkbox" name="agreement_confirm" value="1" form="license-accept-form" required <?= $licenseAccepted ? 'checked' : '' ?> <?= $licenseReady ? '' : 'disabled' ?>>
                                    <span class="license-confirmation__box" aria-hidden="true"><svg viewBox="0 0 16 16"><path d="m3.7 8.2 2.7 2.7 5.9-6"/></svg></span>
                                    <span class="license-confirmation__text"><?= $clang['license_confirm'] ?></span>
                                </label>
                                <button class="button button--primary" id="license-accept-button" type="submit" form="license-accept-form" <?= ($licenseReady && $licenseAccepted) ? '' : 'disabled' ?>>
                                    <span><?= $clang['license_accept'] ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg>
                                </button>
                            <?php elseif ($step === 3): ?>
                                <?php if (!$allChecksPassed): ?>
                                    <span class="environment-action-alert" role="alert">
                                        <span class="environment-action-alert__icon" aria-hidden="true">!</span>
                                        <span><?= aq_install_escape($error ?? $checklang['footer_blocked']) ?></span>
                                    </span>
                                <?php endif; ?>
                                <a
                                    class="button button--secondary environment-refresh-button<?= $checkRefreshRequested ? ' is-complete' : '' ?>"
                                    id="environment-refresh"
                                    href="<?= aq_install_escape(aq_install_url(3, $locale, ['check_refresh' => '1'])) ?>"
                                    data-check-refresh
                                    data-checking-label="<?= aq_install_escape($checklang['refresh_checking']) ?>"
                                    data-complete-label="<?= aq_install_escape($checklang['refresh_done']) ?>"
                                    data-error-label="<?= aq_install_escape($checklang['refresh_failed']) ?>"
                                    aria-live="polite"
                                >
                                    <span data-check-refresh-label><?= $checkRefreshRequested ? $checklang['refresh_done'] : $checklang['refresh'] ?></span>
                                    <?php if ($checkRefreshRequested): ?><small class="environment-refresh-button__duration"><?= aq_install_escape(strtr($checklang['refresh_duration'], ['{seconds}' => number_format($checkElapsedMs / 1000, 2)])) ?></small><?php endif; ?>
                                    <span class="button__spinner" aria-hidden="true"></span>
                                </a>
                                <?php if ($allChecksPassed): ?><a class="button button--primary" href="<?= aq_install_escape(aq_install_url(4, $locale)) ?>"><span><?= $clang['next'] ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg></a><?php else: ?><button class="button button--primary" type="button" disabled><?= $clang['next'] ?></button><?php endif; ?>
                            <?php elseif ($step === 4): ?>
                                <?php if ($error !== null && $databaseDriver !== ''): ?>
                                    <span class="database-action-alert" data-database-action-alert role="alert">
                                        <span class="database-action-alert__icon" aria-hidden="true">!</span>
                                        <span><?= aq_install_escape($error) ?></span>
                                    </span>
                                <?php endif; ?>
                                <button class="database-test-status" data-database-test-status type="button" aria-live="polite" aria-haspopup="dialog" aria-expanded="false" aria-controls="database-test-modal" hidden>
                                    <span class="database-test-status__icon" data-database-test-status-icon aria-hidden="true"></span>
                                    <span data-database-test-status-label></span>
                                </button>
                                <button class="button button--ghost button--small" id="database-change" type="button"<?= $databaseDriver === '' ? ' hidden' : '' ?>><?= $dblang['choice_change'] ?></button>
                                <button class="button button--secondary button--small" id="database-test" type="button"<?= $databaseDriver === '' ? ' hidden' : '' ?>>
                                    <span class="button__label"><?= $dblang['test'] ?></span>
                                    <span class="button__spinner" aria-hidden="true"></span>
                                </button>
                                <button class="button button--primary" id="database-next" type="submit" form="database-form" <?= $databaseDriver === '' ? 'disabled' : '' ?>><span><?= $clang['next'] ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg></button>
                            <?php elseif ($step === 5): ?>
                                <button class="button button--primary" type="submit" form="site-form"><span><?= $clang['next'] ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg></button>
                            <?php elseif ($step === 6): ?>
                                <div class="review-warning review-warning--footer<?= $isReinstallMode ? ' is-danger' : '' ?>" role="status" title="<?= aq_install_escape($dblang[$isRecoverMode ? 'review_recover_warning' : ($isReinstallMode ? 'review_reinstall_warning' : 'review_warning')]) ?>"><span aria-hidden="true">!</span><p><?= $dblang[$isRecoverMode ? 'review_recover_warning' : ($isReinstallMode ? 'review_reinstall_warning' : 'review_warning')] ?></p></div>
                                <button class="button button--primary" id="open-install-confirm" type="button"><span><?= $dblang['review_install'] ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg></button>
                            <?php endif; ?>
                        </div>
                    </footer>
                    <?php endif; ?>
                    <!-- ==================== 结束：固定底部操作区 ==================== -->
                </div>
                <!-- ==================== 结束：Installer 主内容 ==================== -->
            </section>
        </main>
        <!-- ==================== 结束：Installer 正式向导外壳 ==================== -->
    <?php endif; ?>
    </div>

    <template id="aqtide-installer-runtime" data-installer-runtime><?= json_encode([
            'step' => $step,
            'locale' => $locale,
            'baseUrl' => aq_install_web_base(),
            'csrfToken' => $token,
            'licenseReady' => $licenseReady,
            'licenseRemaining' => $licenseRemaining,
            'licenseCountdown' => $clang['license_countdown'],
            'licenseReadComplete' => $clang['license_read_complete'],
            'licenseFooterReady' => $clang['license_footer_ready'],
            'licenseFooterConfirmed' => $clang['license_footer_confirmed'],
            'progressLicenseReading' => $clang['progress_license_reading'],
            'progressLicenseConfirm' => $clang['progress_license_confirm'],
            'progressEnvironmentChecking' => $clang['progress_environment_checking'],
            'progressEnvironmentReady' => $clang['progress_environment_ready'],
            'progressDatabaseSelect' => $clang['progress_database_select'],
            'progressDatabaseFill' => $clang['progress_database_fill'],
            'progressSiteFill' => $clang['progress_site_fill'],
            'progressReview' => $clang['progress_review'],
            'progressInstalling' => $clang['progress_installing'],
            'cleanupSuccess' => $clang['finish_cleanup_success'],
            'cleanupFailed' => $clang['finish_cleanup_failed'],
            'testing' => $dblang['testing'],
            'testAgain' => $dblang['test_again'],
            'databaseTestStatus' => [
                'testing' => $dblang['test_status_testing'],
                'passed' => $dblang['test_status_passed'],
                'failed' => $dblang['test_status_failed'],
            ],
            'installing' => $dblang['installing'],
            'networkError' => $dblang['network_error'],
            'installTimeout' => $dblang['install_timeout'],
            'databaseValidation' => [
                'db_host_required' => $dblang['validation_db_host_required'],
                'db_port_invalid' => $dblang['validation_db_port_invalid'],
                'db_name_required' => $dblang['validation_db_name_required'],
                'db_user_required' => $dblang['validation_db_user_required'],
                'db_prefix_invalid' => $dblang['validation_db_prefix_invalid'],
                'redis_host_required' => $dblang['validation_redis_host_required'],
                'redis_port_invalid' => $dblang['validation_redis_port_invalid'],
                'redis_database_invalid' => $dblang['validation_redis_database_invalid'],
                'generic' => $dblang['validation_generic'],
                'local_summary' => $dblang['validation_local_summary'],
            ],
            'dbDetailDriver' => $dblang['probe_detail_driver'],
            'dbDetailServer' => $dblang['probe_detail_server'],
            'dbDetailDatabase' => $dblang['probe_detail_database'],
            'dbDetailCharset' => $dblang['probe_detail_charset'],
            'dbDetailCollation' => $dblang['probe_detail_collation'],
            'dbDetailExistingCount' => $dblang['probe_detail_existing_count'],
            'dbDetailVersion' => $dblang['probe_detail_version'],
            'dbTablesUnit' => $dblang['probe_tables_unit'],
            'dbRecoverAction' => $dblang['probe_recover'],
            'dbRecoverHint' => $dblang['probe_recover_hint'],
            'dbReinstallAction' => $dblang['probe_reinstall'],
            'dbReinstallConfirm' => $dblang['probe_reinstall_confirm'],
            'dbReinstallSubmit' => $dblang['probe_reinstall_submit'],
            'dbPartialHint' => $dblang['probe_partial'],
            'dbUnknownHint' => $dblang['probe_unknown_hint'],
            'installActivityUnit' => $dblang['install_stage_activity_unit'],
            'installActivityTables' => $dblang['install_stage_activity_tables'],
            'installActivityTableSuccess' => $dblang['install_stage_activity_table_success'],
            'installSetupBridgeUrl' => '/index.php?__aq_install=setup',
            'installProgressUrl' => '/install/progress',
            'installProgressBridgeUrl' => '/index.php?__aq_install=progress',
            'installCleanupBridgeUrl' => '/index.php?__aq_install=cleanup',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></template>
    <script src="<?= aq_install_escape($installPublicAssetPrefix) ?>/js/theme/theme-mode.js?v=<?= aq_install_escape($installThemeVersion) ?>" defer></script>
    <script src="/install/static/install.js?v=<?= aq_install_escape($installAssetVersion) ?>" defer></script>
</body>
</html>
