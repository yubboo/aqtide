<!doctype html>
<html lang="{$locale.code}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{section title}{text admin.admin.title}{/section}</title>
    <link rel="stylesheet" href="{asset css/common.css}">
    <link rel="stylesheet" href="{asset css/admin.css}">
    {section styles}{/section}
    {hook admin.head}
</head>
<body class="aq-admin-body">
    {* ==================== 开始：后台已认证外壳 ==================== *}
    {if $page.admin.authenticated}
    <div class="aq-admin-shell" data-admin-shell>
        <aside class="aq-admin-sidebar" data-admin-sidebar>
            <div class="aq-admin-brand">
                <a href="{route admin.home}" class="aq-admin-brand__link">
                    <span class="aq-admin-brand__mark" aria-hidden="true">A</span>
                    <span class="aq-admin-brand__copy">
                        <strong>{$site.name}</strong>
                        <small>Administration</small>
                    </span>
                </a>
                <button class="aq-admin-sidebar__close" type="button" data-admin-sidebar-close aria-label="关闭菜单">×</button>
            </div>

            <nav class="aq-admin-nav" aria-label="后台导航">
                <span class="aq-admin-nav__label">{text admin.menu.manage}</span>
                <a class="aq-admin-nav__item is-active" href="{route admin.home}">
                    <span class="aq-admin-nav__dot" aria-hidden="true"></span>
                    <span>{text admin.dashboard.title}</span>
                </a>
            </nav>

            <div class="aq-admin-sidebar__footer">
                <a class="aq-admin-site-link" href="{route site.home}">{text admin.admin.back_site}</a>
                <span class="aq-admin-version">AqTide {$site.version}</span>
            </div>
        </aside>

        <button class="aq-admin-sidebar__backdrop" type="button" data-admin-sidebar-close aria-label="关闭菜单"></button>

        <div class="aq-admin-workspace">
            <header class="aq-admin-topbar">
                <div class="aq-admin-topbar__left">
                    <button class="aq-admin-menu-button" type="button" data-admin-sidebar-open aria-label="打开菜单">
                        <span></span><span></span><span></span>
                    </button>
                    <div>
                        <span class="aq-admin-eyebrow">{text admin.dashboard.overview}</span>
                        <strong class="aq-admin-topbar__title">{$page.title}</strong>
                    </div>
                </div>

                <div class="aq-admin-account">
                    <div class="aq-admin-account__copy">
                        <strong>{$page.admin.user.username}</strong>
                        <small>{$page.admin.user.email}</small>
                    </div>
                    <form method="post" action="{route admin.logout}">
                        {csrf}
                        <button class="aq-admin-logout" type="submit">{text admin.admin.logout}</button>
                    </form>
                </div>
            </header>

            <main class="aq-admin-main">
                {section content}{/section}
            </main>
        </div>
    </div>
    {else}
    <main class="aq-admin-login-stage">
        {section content}{/section}
    </main>
    {/if}
    {* ==================== 结束：后台已认证外壳 ==================== *}

    <script src="{asset js/admin.js}" defer></script>
    {section scripts}{/section}
    {hook admin.body.end}
</body>
</html>
