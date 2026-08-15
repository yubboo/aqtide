<!-- 文件说明：默认主题前台认证专用布局；仅加载认证内容与主题资源，不引入公共头部和公共底部。 -->
<!doctype html>
<html lang="{$locale.code}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {* ==================== 开始：认证页面标题 ==================== *}
    <title>{section title}{$site.name}{/section}</title>
    {* ==================== 结束：认证页面标题 ==================== *}

    <link rel="stylesheet" href="{theme-css common}">
    {section styles}{/section}

    {hook site.head}
</head>
<body class="aq-auth-body">
    <main class="aq-auth-shell">
        {section content}{/section}
    </main>

    <footer class="aq-auth-footer">
        <a class="aq-auth-footer__home" href="{route site.home}">{$site.name}</a>
        <a class="aq-auth-footer__link" href="{if $site.auth_footer_url}{$site.auth_footer_url}{else}{route site.home}{/if}">{text site.site.auth_footer.credit}</a>
    </footer>

    <script src="{theme-js common}" defer></script>
    {section scripts}{/section}
    {hook site.body.end}
</body>
</html>
