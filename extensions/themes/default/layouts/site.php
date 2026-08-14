<!doctype html>
<html lang="{$locale.code}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {* ==================== 开始：页面标题 ==================== *}
    <title>{section title}{$site.name}{/section}</title>
    {* ==================== 结束：页面标题 ==================== *}

    <link rel="stylesheet" href="{theme-css common}">
    {section styles}{/section}

    {hook site.head}
</head>
<body>
    {* ==================== 开始：公共页头 ==================== *}
    {view common/header}
    {* ==================== 结束：公共页头 ==================== *}

    <main class="aq-shell">
        {section content}{/section}
    </main>

    {* ==================== 开始：公共页脚 ==================== *}
    {view common/footer}
    {* ==================== 结束：公共页脚 ==================== *}

    <script src="{theme-js common}" defer></script>
    {section scripts}{/section}
    {hook site.body.end}
</body>
</html>


