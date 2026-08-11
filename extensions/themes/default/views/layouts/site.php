<!doctype html>
<html lang="{$locale.code}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {* ==================== 开始：页面标题 ==================== *}
    <title>{section title}{$site.name}{/section}</title>
    {* ==================== 结束：页面标题 ==================== *}

    <link rel="stylesheet" href="{asset css/common.css}">
    {section styles}{/section}

    {hook site.head}
</head>
<body>
    {* ==================== 开始：公共页头 ==================== *}
    {view fragments/header}
    {* ==================== 结束：公共页头 ==================== *}

    <main class="aq-shell">
        {section content}{/section}
    </main>

    {* ==================== 开始：公共页脚 ==================== *}
    {view fragments/footer}
    {* ==================== 结束：公共页脚 ==================== *}

    <script src="{asset js/common.js}" defer></script>
    {section scripts}{/section}
    {hook site.body.end}
</body>
</html>
