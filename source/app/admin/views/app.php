<?php
declare(strict_types=1);

/**
 * AqTide 核心 Vue 后台壳。
 *
 * 此文件属于 App Admin，不使用前台主题模板系统；切换主题不会改变后台界面。
 * 可用变量由 Admin::renderSpaShell() 显式提供，禁止在此读取 Session、数据库或主题配置。
 *
 * @var \AqTide\Core\Asset $asset
 * @var string $apiBase
 * @var string $entryPath
 * @var string $securityPath
 * @var string $locale
 * @var string $siteName
 * @var string $siteVersion
 * @var string $title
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
    <meta name="color-scheme" content="light">
    <title><?= $escape($title) ?> · <?= $escape($siteName) ?></title>
    <link rel="stylesheet" href="<?= $escape($asset->url('admin/admin.css')) ?>">
</head>
<body class="aq-admin-spa-body">
    <!-- Vue 从 data 属性读取当前实例入口，支持 aq-config.php 自定义后台路径。 -->
    <div id="aq-admin-app" class="aq-admin-root aq-admin-loading" aria-live="polite"
         data-admin-entry="<?= $escape($entryPath) ?>"
         data-admin-api-base="<?= $escape($apiBase) ?>"
         data-admin-security-path="<?= $escape($securityPath) ?>"
         data-admin-version="<?= $escape($siteVersion) ?>">
        正在加载管理后台…
    </div>
    <script type="module" src="<?= $escape($asset->url('admin/admin.js')) ?>"></script>
</body>
</html>
