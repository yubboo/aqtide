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
$licenseText = is_file($root . '/LICENSE') ? trim((string) file_get_contents($root . '/LICENSE')) : '';
$siteUrlDefault = aq_install_old('site_url', aq_install_detect_site_url());
$databaseSupport = aq_install_database_support();
$databaseDriver = aq_install_old('db_driver');
if (!in_array($databaseDriver, ['mysql', 'mariadb', 'pgsql'], true)) {
    $databaseDriver = '';
}
$redisEnabled = aq_install_old('redis_enabled') === '1';
$databaseDefaultPort = $databaseDriver === 'pgsql' ? '5432' : '3306';
$licenseRemaining = max(0, 10 - $licenseElapsed);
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
    2 => aq_install_text($root, $locale, 'install', $licenseReady ? 'progress.license_confirm' : 'progress.license_reading'),
    3 => $allChecksPassed
        ? aq_install_text($root, $locale, 'install', 'progress.environment_ready')
        : aq_install_text($root, $locale, 'install', 'progress.environment_checking') . ' ' . $checkSummary['required_passed'] . '/' . $checkSummary['required_total'],
    4 => aq_install_text($root, $locale, 'install', $databaseDriver === '' ? 'progress.database_select' : 'progress.database_fill'),
    5 => aq_install_text($root, $locale, 'install', 'progress.site_fill'),
    6 => aq_install_text($root, $locale, 'install', 'progress.review'),
    7 => aq_install_text($root, $locale, 'install', 'progress.installing'),
    default => aq_install_text($root, $locale, 'install', 'progress.license_reading'),
};

$progressStageText = aq_install_text($root, $locale, 'install', 'progress.stage')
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
    'permissions' => '<path d="M5 7V5.5a3 3 0 0 1 6 0V7"/><rect x="3.5" y="7" width="9" height="6.5" rx="1.5"/>',
    'security' => '<path d="M8 2.5 12.5 4v3.5c0 2.8-1.8 4.8-4.5 6-2.7-1.2-4.5-3.2-4.5-6V4z"/><path d="m6.1 8 1.2 1.2 2.6-2.7"/>',
];
?>
<!doctype html>
<html class="no-js" lang="<?= aq_install_escape($locale) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex,nofollow">
    <title><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'title')) ?></title>
    <script src="/install/static/install-boot.js?v=<?= aq_install_escape($version) ?>"></script>
    <link rel="stylesheet" href="/install/static/install.css?v=<?= aq_install_escape($version) ?>">
</head>
<body data-step="<?= $step ?>">
    <div id="installer-root" data-installer-root data-step="<?= $step ?>">
    <?php if ($step === 1 && !$installed): ?>
        <!-- ==================== 开始：安装欢迎页 ==================== -->
        <main class="welcome-page">
            <details class="locale-menu locale-menu--welcome">
                <summary class="locale-menu__trigger" aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'install', 'language')) ?>">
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
                            <span>Installer <?= aq_install_escape($version) ?></span>
                        </div>
                    </div>

                    <span class="welcome-kicker"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.eyebrow')) ?></span>
                    <h1 id="welcome-title"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.title')) ?></h1>
                    <p class="welcome-lead"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.description')) ?></p>

                    <div class="welcome-actions">
                        <a class="button button--primary button--hero" href="<?= aq_install_escape(aq_install_url(2, $locale)) ?>">
                            <span><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.start')) ?></span>
                            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg>
                        </a>
                        <span class="welcome-duration">
                            <svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.5"/><path d="M8 5v3.4l2.2 1.3"/></svg>
                            <?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.duration')) ?>
                        </span>
                    </div>

                    <div class="welcome-safety">
                        <span class="welcome-safety__icon" aria-hidden="true">
                            <svg viewBox="0 0 18 18"><path d="M9 2.4 14 4v4c0 3.2-2 5.5-5 6.8C6 13.5 4 11.2 4 8V4z"/><path d="m6.8 8.6 1.4 1.4 3.2-3.3"/></svg>
                        </span>
                        <div>
                            <strong><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.safety_title')) ?></strong>
                            <span><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.safety_description')) ?></span>
                        </div>
                    </div>
                </div>
                <!-- ==================== 结束：欢迎页主要介绍 ==================== -->

                <!-- ==================== 开始：AqTide 能力介绍 ==================== -->
                <aside class="welcome-overview" aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.overview_label')) ?>">
                    <div class="welcome-overview__heading">
                        <span><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.overview_label')) ?></span>
                        <strong><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.overview_title')) ?></strong>
                    </div>

                    <div class="welcome-capabilities">
                        <article class="welcome-capability">
                            <span class="welcome-capability__icon welcome-capability__icon--content" aria-hidden="true">
                                <svg viewBox="0 0 18 18"><path d="M4 3.2h7l3 3v8.6H4z"/><path d="M11 3.2v3h3M6.4 9h5.2M6.4 11.6h4"/></svg>
                            </span>
                            <div>
                                <strong><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.capabilities.content_title')) ?></strong>
                                <p><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.capabilities.content_description')) ?></p>
                            </div>
                        </article>

                        <article class="welcome-capability">
                            <span class="welcome-capability__icon welcome-capability__icon--community" aria-hidden="true">
                                <svg viewBox="0 0 18 18"><path d="M3.2 4.2h11.6v7.4H8l-3.6 2.6.8-2.6h-2z"/><path d="M6 7.1h6M6 9.3h4.2"/></svg>
                            </span>
                            <div>
                                <strong><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.capabilities.community_title')) ?></strong>
                                <p><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.capabilities.community_description')) ?></p>
                            </div>
                        </article>

                        <article class="welcome-capability">
                            <span class="welcome-capability__icon welcome-capability__icon--ai" aria-hidden="true">
                                <svg viewBox="0 0 18 18"><path d="m9 2.6 1 3.5 3.5 1L10 8.2 9 11.6 8 8.2 4.5 7.1l3.5-1z"/><path d="m13.6 11 .5 1.7 1.7.5-1.7.5-.5 1.7-.5-1.7-1.7-.5 1.7-.5z"/></svg>
                            </span>
                            <div>
                                <strong><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.capabilities.ai_title')) ?></strong>
                                <p><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.capabilities.ai_description')) ?></p>
                            </div>
                        </article>
                    </div>

                    <div class="welcome-overview__note">
                        <span class="status-dot status-dot--good" aria-hidden="true"></span>
                        <p><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.overview_hint')) ?></p>
                    </div>
                </aside>
                <!-- ==================== 结束：AqTide 能力介绍 ==================== -->

                <!-- ==================== 开始：欢迎页运行环境信息 ==================== -->
                <footer class="welcome-runtime" aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.meta_label')) ?>">
                    <span>PHP <strong><?= aq_install_escape(PHP_VERSION) ?></strong></span>
                    <i aria-hidden="true"></i>
                    <span>AqTide <strong><?= aq_install_escape($version) ?></strong></span>
                    <i aria-hidden="true"></i>
                    <span><?= aq_install_escape(PHP_OS_FAMILY) ?></span>
                    <i aria-hidden="true"></i>
                    <span><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'welcome.footer_hint')) ?></span>
                </footer>
                <!-- ==================== 结束：欢迎页运行环境信息 ==================== -->
            </section>
        </main>
        <!-- ==================== 结束：安装欢迎页 ==================== -->
    <?php else: ?>
        <!-- ==================== 开始：Installer 正式向导外壳 ==================== -->
        <main class="install-app">
            <section class="install-shell install-shell--step-<?= $step ?>" aria-label="AqTide Installer">
                <!-- ==================== 开始：顶部安装状态 ==================== -->
                <div class="install-main">
                    <header class="install-header">
                        <div class="install-header__bar">
                            <div class="brand">
                                <span class="brand__mark" aria-hidden="true">A</span>
                                <div class="brand__text">
                                    <strong>AqTide</strong>
                                    <span>Installer <?= aq_install_escape($version) ?></span>
                                </div>
                            </div>

                            <details class="locale-menu">
                                <summary class="locale-menu__trigger" aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'install', 'language')) ?>">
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
                            style="--aq-install-progress: <?= $installProgress ?>%;"
                            aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'install', 'progress.label')) ?>"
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
                                <div class="install-progress__environment-summary" aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'check', 'summary.status')) ?>">
                                    <article>
                                        <span><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'summary.required')) ?></span>
                                        <strong><?= $checkSummary['required_passed'] ?> / <?= $checkSummary['required_total'] ?></strong>
                                        <small class="<?= $checkSummary['failed'] === 0 ? 'status-good' : 'status-bad' ?>"><?= aq_install_escape($checkSummary['failed'] === 0 ? aq_install_text($root, $locale, 'check', 'summary.all_passed') : aq_install_text($root, $locale, 'check', 'summary.need_fix')) ?></small>
                                    </article>
                                    <article>
                                        <span><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'summary.optional')) ?></span>
                                        <strong><?= $checkSummary['optional_enabled'] ?> / <?= $checkSummary['optional_total'] ?></strong>
                                        <small><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'summary.optional_hint')) ?></small>
                                    </article>
                                    <article class="<?= $allChecksPassed ? 'is-ready' : 'is-blocked' ?>">
                                        <span><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'summary.status')) ?></span>
                                        <strong><?= aq_install_escape($allChecksPassed ? aq_install_text($root, $locale, 'check', 'summary.ready') : aq_install_text($root, $locale, 'check', 'summary.blocked')) ?></strong>
                                        <small><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'summary.status_hint')) ?></small>
                                    </article>
                                </div>
                            <?php endif; ?>
                        </section>
                        <!-- ==================== 结束：安装进度胶囊 ==================== -->
                    </header>
                    <!-- ==================== 结束：顶部安装状态 ==================== -->

                    <!-- ==================== 开始：Installer 主内容 ==================== -->
                    <div class="install-content" id="install-content">
                        <?php if ($error !== null): ?>
                            <div class="notice notice--error<?= $step === 3 ? ' notice--environment-fallback' : '' ?>" role="alert">
                                <span class="notice__icon" aria-hidden="true">!</span>
                                <div>
                                    <strong><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'error_title')) ?></strong>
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
                                    <strong><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'success_title')) ?></strong>
                                    <p><?= aq_install_escape($success) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($step === 2): ?>
                            <!-- ==================== 开始：独立许可协议页 ==================== -->
                            <div class="stage stage--license">
                                <div class="license-status <?= $licenseReady ? 'is-ready' : '' ?>" id="license-status" aria-live="polite">
                                    <span class="license-status__icon" aria-hidden="true">
                                        <svg viewBox="0 0 16 16"><path d="M8 3.2v4.9l3 1.8"/><circle cx="8" cy="8" r="5.2"/></svg>
                                    </span>
                                    <div>
                                        <strong id="license-status-title">
                                            <?= aq_install_escape($licenseReady
                                                ? aq_install_text($root, $locale, 'install', 'license.ready')
                                                : aq_install_text($root, $locale, 'install', 'license.reading')) ?>
                                        </strong>
                                        <small id="license-status-hint">
                                            <?php if ($licenseReady): ?>
                                                <?= aq_install_escape(aq_install_text($root, $locale, 'install', 'license.ready_hint')) ?>
                                            <?php else: ?>
                                                <?= aq_install_escape(aq_install_text($root, $locale, 'install', 'license.scroll_hint')) ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <span class="license-countdown" id="license-countdown" data-remaining="<?= $licenseRemaining ?>">
                                        <?php if ($licenseReady): ?>
                                            <?= aq_install_escape(aq_install_text($root, $locale, 'install', 'license.read_complete')) ?>
                                        <?php else: ?>
                                            <?= $licenseRemaining ?>s
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <div
                                    class="license-document"
                                    id="license-document"
                                    tabindex="0"
                                    role="region"
                                    aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'install', 'license.reader_label')) ?>"
                                ><pre><?= aq_install_escape($licenseText) ?></pre></div>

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
                                <div class="stage-heading stage-heading--compact">
                                    <span class="eyebrow"><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'eyebrow')) ?></span>
                                    <h1><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'title')) ?></h1>
                                    <p><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'description')) ?></p>
                                </div>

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
                                        <details class="check-card <?= $groupFailed === 0 ? 'is-good' : 'is-bad' ?>" <?= $groupKey === 'runtime' ? 'open' : '' ?>>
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
                                                            <?= aq_install_escape($row['required']
                                                                ? aq_install_text($root, $locale, 'check', 'required')
                                                                : aq_install_text($root, $locale, 'check', 'optional')) ?>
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

                                <div class="stage-heading stage-heading--compact">
                                    <span class="eyebrow"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'eyebrow')) ?></span>
                                    <h1><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'database_page.title')) ?></h1>
                                    <p><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'database_page.description')) ?></p>
                                </div>

                                <div class="database-configurator<?= $databaseDriver !== '' ? ' has-selection is-configuring' : '' ?>" data-database-configurator data-initial-driver="<?= aq_install_escape($databaseDriver) ?>">
                                    <section class="database-choice" data-database-choice>
                                        <div class="database-choice__heading">
                                            <div>
                                                <span class="section-number">01</span>
                                                <h2><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.title')) ?></h2>
                                                <p><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.description')) ?></p>
                                            </div>
                                        </div>

                                        <div class="database-choice-grid">
                                            <?php foreach ([
                                                'mysql' => ['MY', 'MySQL', 'mysql'],
                                                'pgsql' => ['PG', 'PostgreSQL', 'pgsql'],
                                                'mariadb' => ['MD', 'MariaDB', 'mariadb'],
                                            ] as $driverKey => [$mark, $driverName, $descriptionKey]): ?>
                                                <label class="database-choice-card<?= !$databaseSupport[$driverKey] ? ' is-unavailable' : '' ?>">
                                                    <input type="radio" name="db_driver" value="<?= aq_install_escape($driverKey) ?>" required <?= $databaseDriver === $driverKey ? 'checked' : '' ?> <?= $databaseSupport[$driverKey] ? '' : 'disabled' ?>>
                                                    <span class="database-choice-card__top">
                                                        <span class="database-choice-card__mark database-choice-card__mark--<?= aq_install_escape($driverKey) ?>"><?= aq_install_escape($mark) ?></span>
                                                        <span class="database-choice-card__state"><?= aq_install_escape($databaseSupport[$driverKey]
                                                            ? aq_install_text($root, $locale, 'database', 'choice.available')
                                                            : aq_install_text($root, $locale, 'database', 'choice.unavailable')) ?></span>
                                                    </span>
                                                    <strong><?= aq_install_escape($driverName) ?></strong>
                                                    <small><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.' . $descriptionKey)) ?></small>
                                                </label>
                                            <?php endforeach; ?>

                                            <label class="database-choice-card database-choice-card--optional<?= !$databaseSupport['redis'] ? ' is-unavailable' : '' ?>">
                                                <input type="checkbox" name="redis_enabled" value="1" <?= $redisEnabled ? 'checked' : '' ?> <?= $databaseSupport['redis'] ? '' : 'disabled' ?>>
                                                <span class="database-choice-card__top">
                                                    <span class="database-choice-card__mark database-choice-card__mark--redis">R</span>
                                                    <span class="database-choice-card__state"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.optional')) ?></span>
                                                </span>
                                                <strong>Redis</strong>
                                                <small><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.redis')) ?></small>
                                            </label>
                                        </div>

                                        <div class="database-choice__actions">
                                            <span data-database-choice-hint><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.hint')) ?></span>
                                            <button class="button button--primary" id="database-choice-continue" type="button" <?= $databaseDriver !== '' ? '' : 'disabled' ?>>
                                                <span><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.continue')) ?></span>
                                                <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg>
                                            </button>
                                        </div>
                                    </section>

                                    <div class="database-details" data-database-details>
                                        <section class="form-section form-section--database">
                                            <div class="form-section__heading">
                                                <div>
                                                    <span class="section-number">02</span>
                                                    <h2><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'database_section.title')) ?></h2>
                                                    <p><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'database_section.description')) ?></p>
                                                </div>
                                            </div>

                                            <div class="database-selected" data-database-selected aria-live="polite"></div>

                                            <div class="field-list field-list--single">
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.host')) ?></span>
                                                    <span class="field-row__control"><input name="db_host" value="<?= aq_install_escape(aq_install_old('db_host', '127.0.0.1')) ?>" autocomplete="off" required><small><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'hints.host')) ?></small></span>
                                                </label>
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.port')) ?></span>
                                                    <span class="field-row__control"><input name="db_port" type="number" min="1" max="65535" value="<?= aq_install_escape(aq_install_old('db_port', $databaseDefaultPort)) ?>" required data-database-port></span>
                                                </label>
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.name')) ?></span>
                                                    <span class="field-row__control"><input name="db_name" value="<?= aq_install_escape(aq_install_old('db_name')) ?>" autocomplete="off" required><small><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'hints.name')) ?></small></span>
                                                </label>
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.user')) ?></span>
                                                    <span class="field-row__control"><input name="db_user" value="<?= aq_install_escape(aq_install_old('db_user')) ?>" autocomplete="username" required></span>
                                                </label>
                                                <div class="field-row">
                                                    <label class="field-row__label" for="database-password"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.password')) ?></label>
                                                    <span class="field-row__control">
                                                        <span class="password-input-wrap">
                                                            <input id="database-password" name="db_password" type="password" autocomplete="current-password">
                                                            <button class="password-visibility-toggle" type="button" data-password-toggle aria-pressed="false"
                                                                data-show-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.show')) ?>"
                                                                data-hide-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.hide')) ?>"
                                                                aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.show')) ?>">
                                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-5.5 9.5-5.5S21.5 12 21.5 12 18.1 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/><path class="password-visibility-toggle__slash" d="M5 4.7 19 19.3"/></svg>
                                                            </button>
                                                        </span>
                                                    </span>
                                                </div>
                                                <label class="field-row">
                                                    <span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.prefix')) ?></span>
                                                    <span class="field-row__control"><input name="db_prefix" value="<?= aq_install_escape(aq_install_old('db_prefix', 'aq_')) ?>" maxlength="32" required></span>
                                                </label>
                                            </div>

                                            <div class="redis-config<?= $redisEnabled ? ' is-enabled' : '' ?>" data-redis-config>
                                                <div class="redis-config__heading">
                                                    <div>
                                                        <span><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'redis.title')) ?></span>
                                                        <strong><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'redis.description')) ?></strong>
                                                    </div>
                                                    <span class="database-choice-card__state"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.optional')) ?></span>
                                                </div>
                                                <div class="field-list field-list--single">
                                                    <label class="field-row"><span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.redis_host')) ?></span><span class="field-row__control"><input name="redis_host" value="<?= aq_install_escape(aq_install_old('redis_host', '127.0.0.1')) ?>" autocomplete="off"></span></label>
                                                    <label class="field-row"><span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.redis_port')) ?></span><span class="field-row__control"><input name="redis_port" type="number" min="1" max="65535" value="<?= aq_install_escape(aq_install_old('redis_port', '6379')) ?>"></span></label>
                                                    <label class="field-row"><span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.redis_database')) ?></span><span class="field-row__control"><input name="redis_database" type="number" min="0" max="15" value="<?= aq_install_escape(aq_install_old('redis_database', '0')) ?>"></span></label>
                                                    <label class="field-row"><span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.redis_prefix')) ?></span><span class="field-row__control"><input name="redis_prefix" value="<?= aq_install_escape(aq_install_old('redis_prefix', 'aqtide:')) ?>" maxlength="64"></span></label>
                                                    <div class="field-row"><label class="field-row__label" for="redis-password"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.redis_password')) ?></label><span class="field-row__control"><span class="password-input-wrap"><input id="redis-password" name="redis_password" type="password" autocomplete="current-password"><button class="password-visibility-toggle" type="button" data-password-toggle aria-pressed="false" data-show-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.show')) ?>" data-hide-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.hide')) ?>" aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.show')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-5.5 9.5-5.5S21.5 12 21.5 12 18.1 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/><path class="password-visibility-toggle__slash" d="M5 4.7 19 19.3"/></svg></button></span></span></div>
                                                </div>
                                            </div>

                                            <div class="connection-result" id="database-result" hidden aria-live="polite"></div>
                                        </section>
                                    </div>
                                </div>
                            </form>
                            <!-- ==================== 结束：数据库配置 ==================== -->

                        <?php elseif ($step === 5): ?>
                            <!-- ==================== 开始：站点与管理员配置 ==================== -->
                            <form id="site-form" class="stage stage--site" method="post" action="<?= aq_install_escape(aq_install_web_base()) ?>" novalidate>
                                <input type="hidden" name="_token" value="<?= aq_install_escape($token) ?>">
                                <input type="hidden" name="locale" value="<?= aq_install_escape($locale) ?>">
                                <input type="hidden" name="action" value="save_site">

                                <div class="stage-heading stage-heading--compact">
                                    <span class="eyebrow"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'site_page.eyebrow')) ?></span>
                                    <h1><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'site_page.title')) ?></h1>
                                    <p><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'site_page.description')) ?></p>
                                </div>

                                <section class="form-section form-section--stacked">
                                    <div class="form-section__heading"><div><span class="section-number">01</span><h2><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'site_section.title')) ?></h2><p><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'site_section.description')) ?></p></div></div>
                                    <div class="field-list field-list--single">
                                        <label class="field-row"><span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.site_name')) ?></span><span class="field-row__control"><input name="site_name" value="<?= aq_install_escape(aq_install_old('site_name', 'AqTide')) ?>" maxlength="120" required></span></label>
                                        <label class="field-row"><span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.site_url')) ?></span><span class="field-row__control"><input name="site_url" type="url" value="<?= aq_install_escape($siteUrlDefault) ?>" required></span></label>
                                    </div>
                                </section>

                                <section class="form-section form-section--stacked">
                                    <div class="form-section__heading"><div><span class="section-number">02</span><h2><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'admin_section.title')) ?></h2><p><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'admin_section.description')) ?></p></div></div>
                                    <div class="field-list field-list--single">
                                        <label class="field-row">
                                            <span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.admin_user')) ?></span>
                                            <span class="field-row__control">
                                                <input name="admin_user" value="<?= aq_install_escape(aq_install_old('admin_user')) ?>" minlength="1" maxlength="64" autocomplete="username" required>
                                                <small><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'hints.admin_user')) ?></small>
                                            </span>
                                        </label>
                                        <label class="field-row"><span class="field-row__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.admin_email')) ?></span><span class="field-row__control"><input name="admin_email" type="email" value="<?= aq_install_escape(aq_install_old('admin_email')) ?>" autocomplete="email" required></span></label>
                                        <div class="field-row field-row--password">
                                            <label class="field-row__label" for="admin-password"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.admin_password')) ?></label>
                                            <span class="field-row__control">
                                                <span class="password-input-wrap">
                                                    <input id="admin-password" name="admin_password" type="password" minlength="8" maxlength="128" autocomplete="new-password" data-password-strength-input required>
                                                    <button class="password-visibility-toggle" type="button" data-password-toggle aria-pressed="false"
                                                        data-show-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.show')) ?>"
                                                        data-hide-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.hide')) ?>"
                                                        aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.show')) ?>">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-5.5 9.5-5.5S21.5 12 21.5 12 18.1 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/><path class="password-visibility-toggle__slash" d="M5 4.7 19 19.3"/></svg>
                                                    </button>
                                                </span>
                                                <span class="password-strength-slot" aria-hidden="true">
                                                    <span class="password-strength" data-password-strength
                                                        data-label-empty="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.empty')) ?>"
                                                        data-label-weak="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.weak')) ?>"
                                                        data-label-fair="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.fair')) ?>"
                                                        data-label-strong="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.strong')) ?>"
                                                        data-label-very-strong="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.very_strong')) ?>"
                                                        data-hint-short="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.short')) ?>"
                                                        data-hint-mix="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.mix')) ?>"
                                                        data-hint-good="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.good')) ?>"
                                                        aria-live="polite">
                                                        <span class="password-strength__meta"><span><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.label')) ?></span><strong data-password-strength-label><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.empty')) ?></strong></span>
                                                        <span class="password-strength__track" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                                                        <small data-password-strength-hint><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'hints.admin_password')) ?></small>
                                                    </span>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="field-row field-row--password-confirm">
                                            <label class="field-row__label" for="admin-password-confirm"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.admin_password_confirm')) ?></label>
                                            <span class="field-row__control">
                                                <span class="password-input-wrap">
                                                    <input id="admin-password-confirm" name="admin_password_confirm" type="password" minlength="8" maxlength="128" autocomplete="new-password" data-password-confirm-input required>
                                                    <button class="password-visibility-toggle" type="button" data-password-toggle aria-pressed="false"
                                                        data-show-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.show')) ?>"
                                                        data-hide-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.hide')) ?>"
                                                        aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_visibility.show')) ?>">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-5.5 9.5-5.5S21.5 12 21.5 12 18.1 17.5 12 17.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/><path class="password-visibility-toggle__slash" d="M5 4.7 19 19.3"/></svg>
                                                    </button>
                                                </span>
                                                <small class="password-confirm-status" data-password-confirm-status
                                                    data-match="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.match')) ?>"
                                                    data-mismatch="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'password_strength.mismatch')) ?>"
                                                    aria-live="polite"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'hints.admin_password_confirm')) ?></small>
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
                                <div class="stage-heading stage-heading--compact">
                                    <span class="eyebrow"><?= aq_install_escape(aq_install_text($root, $locale, 'database', $isRecoverMode ? 'review.recover_eyebrow' : 'review.eyebrow')) ?></span>
                                    <h1><?= aq_install_escape(aq_install_text($root, $locale, 'database', $isRecoverMode ? 'review.recover_title' : 'review.title')) ?></h1>
                                    <p><?= aq_install_escape(aq_install_text($root, $locale, 'database', $isRecoverMode ? 'review.recover_description' : 'review.description')) ?></p>
                                </div>

                                <div class="review-stack">
                                    <?php if ($isRecoverMode): ?>
                                    <section class="review-card review-card--recovery">
                                        <div class="review-card__heading"><span>01</span><strong><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.recovery')) ?></strong></div>
                                        <dl class="review-list">
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.current_version')) ?></dt><dd><?= aq_install_escape((string) ($existingInstallation['version'] ?? '-')) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.target_version')) ?></dt><dd><?= aq_install_escape($version) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.site_name')) ?></dt><dd><?= aq_install_escape($reviewSiteName !== '' ? $reviewSiteName : '-') ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.site_url')) ?></dt><dd><?= aq_install_escape($reviewSiteUrl !== '' ? $reviewSiteUrl : '-') ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.table_count')) ?></dt><dd><?= (int) ($existingInstallation['table_count'] ?? 0) ?></dd></div>
                                        </dl>
                                        <p class="review-security-note"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.recover_preserve')) ?></p>
                                    </section>
                                    <?php endif; ?>

                                    <section class="review-card">
                                        <div class="review-card__heading"><span><?= $isRecoverMode ? '02' : '01' ?></span><strong><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.database')) ?></strong></div>
                                        <dl class="review-list">
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.driver')) ?></dt><dd><?= aq_install_escape($reviewDriverLabel) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.host')) ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_host'] ?? '')) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.port')) ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_port'] ?? '')) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.name')) ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_name'] ?? '')) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.user')) ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_user'] ?? '')) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.prefix')) ?></dt><dd><?= aq_install_escape((string) ($databaseSession['db_prefix'] ?? '')) ?></dd></div>
                                            <div><dt>Redis</dt><dd><?= (($databaseSession['redis_enabled'] ?? '') === '1') ? aq_install_escape(aq_install_text($root, $locale, 'database', 'review.enabled')) : aq_install_escape(aq_install_text($root, $locale, 'database', 'review.disabled')) ?></dd></div>
                                        </dl>
                                    </section>

                                    <?php if (!$isRecoverMode): ?>
                                    <section class="review-card">
                                        <div class="review-card__heading"><span>02</span><strong><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.site_admin')) ?></strong></div>
                                        <dl class="review-list">
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.site_name')) ?></dt><dd><?= aq_install_escape((string) ($siteSession['site_name'] ?? '')) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.site_url')) ?></dt><dd><?= aq_install_escape((string) ($siteSession['site_url'] ?? '')) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.admin_user')) ?></dt><dd><?= aq_install_escape((string) ($siteSession['admin_user'] ?? '')) ?></dd></div>
                                            <div><dt><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'fields.admin_email')) ?></dt><dd><?= aq_install_escape((string) ($siteSession['admin_email'] ?? '')) ?></dd></div>
                                        </dl>
                                        <p class="review-security-note"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.password_hidden')) ?></p>
                                    </section>
                                    <?php endif; ?>
                                </div>

                                <div class="review-warning<?= $isReinstallMode ? ' is-danger' : '' ?>"><span aria-hidden="true">!</span><p><?= aq_install_escape(aq_install_text($root, $locale, 'database', $isRecoverMode ? 'review.recover_warning' : ($isReinstallMode ? 'review.reinstall_warning' : 'review.warning'))) ?></p></div>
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
                                    <h2 id="install-confirm-title"><?= aq_install_escape(aq_install_text($root, $locale, 'database', $isRecoverMode ? 'confirm.recover_title' : ($isReinstallMode ? 'confirm.reinstall_title' : 'confirm.title'))) ?></h2>
                                    <p><?= aq_install_escape(aq_install_text($root, $locale, 'database', $isRecoverMode ? 'confirm.recover_description' : ($isReinstallMode ? 'confirm.reinstall_description' : 'confirm.description'))) ?></p>
                                    <div class="install-confirm-modal__actions">
                                        <button class="button button--ghost" type="button" data-modal-close><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'confirm.cancel')) ?></button>
                                        <button class="button button--primary" type="submit" form="review-confirm-form"><?= aq_install_escape(aq_install_text($root, $locale, 'database', $isRecoverMode ? 'confirm.recover_install' : ($isReinstallMode ? 'confirm.reinstall_install' : 'confirm.install'))) ?></button>
                                    </div>
                                </section>
                            </div>
                            <!-- ==================== 结束：安装信息复核 ==================== -->

                        <?php elseif ($step === 7): ?>
                            <!-- ==================== 开始：正式安装事务 ==================== -->
                            <div class="stage stage--installing" data-final-install-stage>
                                <section class="install-transaction" id="install-transaction" aria-live="polite">
                                    <span class="eyebrow"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'install_stage.eyebrow')) ?></span>
                                    <h1><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'install_stage.title')) ?></h1>
                                    <div class="transaction-progress-panel">
                                        <div class="transaction-progress__percent" data-transaction-percent aria-live="polite">1%</div>
                                        <div class="transaction-progress is-running" data-transaction-progress role="progressbar" aria-label="<?= aq_install_escape(aq_install_text($root, $locale, 'database', 'install_stage.progress_label')) ?>" aria-valuemin="1" aria-valuemax="100" aria-valuenow="1">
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
                                        <div class="transaction-progress__cheer"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'install_stage.progress_cheer')) ?></div>
                                        <p class="transaction-progress__status" id="install-transaction-status"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'install_stage.description')) ?></p>
                                    </div>
                                    <div class="install-transaction__security"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'install_stage.security')) ?></div>
                                    <div class="transaction-activity" data-transaction-activity>
                                        <div class="transaction-activity__heading">
                                            <strong><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'install_stage.activity_title')) ?></strong>
                                            <span data-transaction-task-count>0 <?= aq_install_escape(aq_install_text($root, $locale, 'database', 'install_stage.activity_unit')) ?></span>
                                        </div>
                                        <ol class="transaction-activity__list" data-transaction-tasks></ol>
                                    </div>
                                </section>

                                <section class="installation-finish" id="installation-finish" hidden>
                                    <span class="installation-finish__mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12.5 4.2 4.2L19 7"/></svg></span>
                                    <span class="eyebrow"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'finish.eyebrow')) ?></span>
                                    <h1><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'finish.title')) ?></h1>
                                    <p><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'finish.description')) ?></p>
                                    <div class="installation-finish__reminder"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'finish.delete_description')) ?></div>
                                    <div class="installation-finish__actions">
                                        <a class="button button--secondary" href="/"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'finish.enter_home')) ?></a>
                                        <a class="button button--primary" href="/admin"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'finish.enter_admin')) ?></a>
                                        <button class="button button--ghost" id="delete-installer" type="button"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'finish.delete_installer')) ?></button>
                                    </div>
                                    <p class="installation-finish__cleanup-status" id="installer-cleanup-status" hidden></p>
                                </section>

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
                                <button class="button button--ghost" type="submit" form="license-reject-form"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'license.reject')) ?></button>
                            <?php elseif ($step === 3): ?>
                                <a class="button button--ghost" href="<?= aq_install_escape(aq_install_url(2, $locale)) ?>"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'previous')) ?></a>
                            <?php elseif ($step === 4): ?>
                                <a class="button button--ghost" href="<?= aq_install_escape(aq_install_url(3, $locale)) ?>"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'previous')) ?></a>
                            <?php elseif ($step === 5): ?>
                                <a class="button button--ghost" href="<?= aq_install_escape(aq_install_url(4, $locale)) ?>"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'previous')) ?></a>
                            <?php elseif ($step === 6): ?>
                                <a class="button button--ghost" href="<?= aq_install_escape(aq_install_url(5, $locale)) ?>"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'previous')) ?></a>
                            <?php endif; ?>
                        </div>

                        <div class="install-actions__hint">
                            <?php if ($step === 2): ?>
                                <span class="status-dot <?= $licenseReady ? 'status-dot--good' : 'status-dot--neutral' ?>" id="license-footer-dot"></span>
                                <span id="license-footer-hint"><?= aq_install_escape($licenseReady
                                    ? aq_install_text($root, $locale, 'install', 'license.footer_ready')
                                    : aq_install_text($root, $locale, 'install', 'license.footer_wait')) ?></span>
                            <?php elseif ($step === 3): ?>
                                <?php if ($allChecksPassed): ?>
                                    <span class="status-dot status-dot--good"></span>
                                    <?= aq_install_escape(aq_install_text($root, $locale, 'check', 'footer_ready')) ?>
                                <?php endif; ?>
                            <?php elseif ($step === 4): ?>
                                <span class="status-dot status-dot--neutral"></span><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'footer_database')) ?>
                            <?php elseif ($step === 5): ?>
                                <span class="status-dot status-dot--neutral"></span><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'footer_site')) ?>
                            <?php elseif ($step === 6): ?>
                                <span class="status-dot status-dot--good"></span><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'footer_review')) ?>
                            <?php endif; ?>
                        </div>

                        <div class="install-actions__right">
                            <?php if ($step === 2): ?>
                                <label class="license-confirmation<?= $licenseReady ? '' : ' is-disabled' ?>" id="license-confirmation" for="license-agreement-confirm">
                                    <input id="license-agreement-confirm" type="checkbox" name="agreement_confirm" value="1" form="license-accept-form" required <?= $licenseAccepted ? 'checked' : '' ?> <?= $licenseReady ? '' : 'disabled' ?>>
                                    <span class="license-confirmation__box" aria-hidden="true"><svg viewBox="0 0 16 16"><path d="m3.7 8.2 2.7 2.7 5.9-6"/></svg></span>
                                    <span class="license-confirmation__text"><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'license.confirm')) ?></span>
                                </label>
                                <button class="button button--primary" id="license-accept-button" type="submit" form="license-accept-form" <?= ($licenseReady && $licenseAccepted) ? '' : 'disabled' ?>>
                                    <span><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'license.accept')) ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg>
                                </button>
                            <?php elseif ($step === 3): ?>
                                <?php if (!$allChecksPassed): ?>
                                    <span class="environment-action-alert" role="alert">
                                        <span class="environment-action-alert__icon" aria-hidden="true">!</span>
                                        <span><?= aq_install_escape($error ?? aq_install_text($root, $locale, 'check', 'footer_blocked')) ?></span>
                                    </span>
                                <?php endif; ?>
                                <a class="button button--secondary" href="<?= aq_install_escape(aq_install_url(3, $locale)) ?>"><?= aq_install_escape(aq_install_text($root, $locale, 'check', 'refresh')) ?></a>
                                <?php if ($allChecksPassed): ?><a class="button button--primary" href="<?= aq_install_escape(aq_install_url(4, $locale)) ?>"><span><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'next')) ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg></a><?php else: ?><button class="button button--primary" type="button" disabled><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'next')) ?></button><?php endif; ?>
                            <?php elseif ($step === 4): ?>
                                <button class="button button--ghost button--small" id="database-change" type="button" <?= $databaseDriver === '' ? 'hidden' : '' ?>><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'choice.change')) ?></button>
                                <button class="button button--secondary button--small" id="database-test" type="button" <?= $databaseDriver === '' ? 'hidden' : '' ?>><span class="button__label"><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'test')) ?></span><span class="button__spinner" aria-hidden="true"></span></button>
                                <button class="button button--primary" id="database-next" type="submit" form="database-form" <?= $databaseDriver === '' ? 'hidden disabled' : '' ?>><span><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'next')) ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg></button>
                            <?php elseif ($step === 5): ?>
                                <button class="button button--primary" type="submit" form="site-form"><span><?= aq_install_escape(aq_install_text($root, $locale, 'install', 'next')) ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg></button>
                            <?php elseif ($step === 6): ?>
                                <button class="button button--primary" id="open-install-confirm" type="button"><span><?= aq_install_escape(aq_install_text($root, $locale, 'database', 'review.install')) ?></span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8h8M8.5 4.5 12 8l-3.5 3.5"/></svg></button>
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
            'licenseReadyText' => aq_install_text($root, $locale, 'install', 'license.ready'),
            'licenseReadyHint' => aq_install_text($root, $locale, 'install', 'license.ready_hint'),
            'licenseReadComplete' => aq_install_text($root, $locale, 'install', 'license.read_complete'),
            'licenseFooterReady' => aq_install_text($root, $locale, 'install', 'license.footer_ready'),
            'licenseFooterConfirmed' => aq_install_text($root, $locale, 'install', 'license.footer_confirmed'),
            'progressLicenseReading' => aq_install_text($root, $locale, 'install', 'progress.license_reading'),
            'progressLicenseConfirm' => aq_install_text($root, $locale, 'install', 'progress.license_confirm'),
            'progressEnvironmentChecking' => aq_install_text($root, $locale, 'install', 'progress.environment_checking'),
            'progressEnvironmentReady' => aq_install_text($root, $locale, 'install', 'progress.environment_ready'),
            'progressDatabaseSelect' => aq_install_text($root, $locale, 'install', 'progress.database_select'),
            'progressDatabaseFill' => aq_install_text($root, $locale, 'install', 'progress.database_fill'),
            'progressSiteFill' => aq_install_text($root, $locale, 'install', 'progress.site_fill'),
            'progressReview' => aq_install_text($root, $locale, 'install', 'progress.review'),
            'progressInstalling' => aq_install_text($root, $locale, 'install', 'progress.installing'),
            'cleanupSuccess' => aq_install_text($root, $locale, 'install', 'finish.cleanup_success'),
            'cleanupFailed' => aq_install_text($root, $locale, 'install', 'finish.cleanup_failed'),
            'testing' => aq_install_text($root, $locale, 'database', 'testing'),
            'testAgain' => aq_install_text($root, $locale, 'database', 'test_again'),
            'installing' => aq_install_text($root, $locale, 'database', 'installing'),
            'networkError' => aq_install_text($root, $locale, 'database', 'network_error'),
            'installTimeout' => aq_install_text($root, $locale, 'database', 'install_timeout'),
            'databaseValidation' => [
                'db_host_required' => aq_install_text($root, $locale, 'database', 'validation.db_host_required'),
                'db_port_invalid' => aq_install_text($root, $locale, 'database', 'validation.db_port_invalid'),
                'db_name_required' => aq_install_text($root, $locale, 'database', 'validation.db_name_required'),
                'db_user_required' => aq_install_text($root, $locale, 'database', 'validation.db_user_required'),
                'db_prefix_invalid' => aq_install_text($root, $locale, 'database', 'validation.db_prefix_invalid'),
                'redis_host_required' => aq_install_text($root, $locale, 'database', 'validation.redis_host_required'),
                'redis_port_invalid' => aq_install_text($root, $locale, 'database', 'validation.redis_port_invalid'),
                'redis_database_invalid' => aq_install_text($root, $locale, 'database', 'validation.redis_database_invalid'),
                'generic' => aq_install_text($root, $locale, 'database', 'validation.generic'),
                'local_summary' => aq_install_text($root, $locale, 'database', 'validation.local_summary'),
            ],
            'dbDetailDriver' => aq_install_text($root, $locale, 'database', 'probe.detail_driver'),
            'dbDetailServer' => aq_install_text($root, $locale, 'database', 'probe.detail_server'),
            'dbDetailDatabase' => aq_install_text($root, $locale, 'database', 'probe.detail_database'),
            'dbDetailCharset' => aq_install_text($root, $locale, 'database', 'probe.detail_charset'),
            'dbDetailCollation' => aq_install_text($root, $locale, 'database', 'probe.detail_collation'),
            'dbDetailExistingCount' => aq_install_text($root, $locale, 'database', 'probe.detail_existing_count'),
            'dbDetailVersion' => aq_install_text($root, $locale, 'database', 'probe.detail_version'),
            'dbTablesUnit' => aq_install_text($root, $locale, 'database', 'probe.tables_unit'),
            'dbRecoverAction' => aq_install_text($root, $locale, 'database', 'probe.recover'),
            'dbRecoverHint' => aq_install_text($root, $locale, 'database', 'probe.recover_hint'),
            'dbReinstallAction' => aq_install_text($root, $locale, 'database', 'probe.reinstall'),
            'dbReinstallConfirm' => aq_install_text($root, $locale, 'database', 'probe.reinstall_confirm'),
            'dbReinstallSubmit' => aq_install_text($root, $locale, 'database', 'probe.reinstall_submit'),
            'dbUnknownHint' => aq_install_text($root, $locale, 'database', 'probe.unknown_hint'),
            'installActivityUnit' => aq_install_text($root, $locale, 'database', 'install_stage.activity_unit'),
            'installActivityTables' => aq_install_text($root, $locale, 'database', 'install_stage.activity_tables'),
            'installActivityTableSuccess' => aq_install_text($root, $locale, 'database', 'install_stage.activity_table_success'),
            'installSetupBridgeUrl' => '/index.php?__aq_install=setup',
            'installProgressUrl' => '/install/progress',
            'installProgressBridgeUrl' => '/index.php?__aq_install=progress',
            'installCleanupBridgeUrl' => '/index.php?__aq_install=cleanup',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></template>
    <script src="/install/static/install.js?v=<?= aq_install_escape($version) ?>" defer></script>
</body>
</html>
