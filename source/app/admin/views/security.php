<?php
declare(strict_types=1);

/**
 * AqTide 后台安全入口页面。
 *
 * 该页面只负责登录前的安全门展示与 CSRF 表单提交，不加载 Vue 后台壳；
 * 页面公共头尾复用当前前台主题片段，通过后才允许进入 /{admin-entry}/login。
 *
 * @var string $locale
 * @var string $siteName
 * @var string $title
 * @var string $entryPath
 * @var string $csrf
 * @var string $securityDescription
 * @var string $securityMessage
 * @var string $securitySubmit
 * @var string $securityTransitionMessage
 * @var string $securityTransitionStatus
 * @var string $securityImageLight
 * @var string $securityImageDark
 * @var string $themeBootScript
 * @var string $themeModeScript
 * @var string $themeCssUrl
 * @var string $publicHeader
 * @var string $publicFooter
 * @var string $securityEntryScript
 * @var \AqTide\Core\Asset $asset
 */

$escape = static fn (string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<!doctype html>
<html lang="<?= $escape($locale) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= $escape($title) ?> · <?= $escape($siteName) ?></title>
    <script src="<?= $escape($themeBootScript) ?>"></script>
    <link rel="stylesheet" href="<?= $escape($themeCssUrl) ?>">
    <link rel="stylesheet" href="<?= $escape($asset->url('css/theme/theme.css')) ?>">
    <link rel="stylesheet" href="<?= $escape($asset->url('admin/admin.css')) ?>">
</head>
<body class="aq-admin-security-body is-restoring" data-entry-path="<?= $escape($entryPath) ?>">
    <div class="aq-admin-security-page">
        <?= $publicHeader ?>
        <main class="aq-admin-security-stage" aria-labelledby="aq-admin-security-title">
            <section class="aq-admin-security-panel">
                <h1 id="aq-admin-security-title"><?= $escape($title) ?></h1>
                <p class="aq-admin-security-description"><?= $escape($securityDescription) ?></p>
                <div class="aq-admin-security-images" aria-hidden="true">
                    <img class="aq-admin-security-image aq-admin-security-image--light" src="<?= $escape($securityImageLight) ?>" alt="" width="180" height="180">
                    <img class="aq-admin-security-image aq-admin-security-image--dark" src="<?= $escape($securityImageDark) ?>" alt="" width="180" height="180">
                </div>
                <p class="aq-admin-security-message"><?= $escape($securityMessage) ?></p>
                <form id="aq-admin-security-form" method="post" action="<?= $escape($entryPath) ?>/security/verify" data-entry-path="<?= $escape($entryPath) ?>">
                    <input type="hidden" name="_token" value="<?= $escape($csrf) ?>">
                    <button class="aq-admin-security-submit" type="submit"><?= $escape($securitySubmit) ?></button>
                </form>
                <p class="aq-admin-security-footer">AqTide · Secure Entry</p>
            </section>
            <noscript>请启用 JavaScript 后继续，安全入口需要为当前标签页建立独立凭证。</noscript>
        </main>
        <?= $publicFooter ?>
    </div>
    <section class="aq-admin-security-transition" data-security-transition aria-hidden="true">
        <div class="aq-admin-security-transition__inner" role="status" aria-live="polite">
            <strong class="aq-admin-security-transition__title"><?= $escape($title) ?></strong>
            <span class="aq-admin-security-transition__message" data-security-transition-message><?= $escape($securityTransitionMessage) ?></span>
            <span class="aq-admin-security-transition__percent" data-security-transition-percent>0%</span>
            <div class="aq-admin-security-transition__bar" role="progressbar" aria-label="<?= $escape($securityTransitionMessage) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                <span class="aq-admin-security-transition__bar-fill" data-security-transition-fill></span>
            </div>
            <span class="aq-admin-security-transition__status" data-security-transition-status><?= $escape($securityTransitionStatus) ?></span>
        </div>
    </section>
    <script src="<?= $escape($themeModeScript) ?>" defer></script>
    <script type="module" src="<?= $escape($securityEntryScript) ?>"></script>
</body>
</html>
