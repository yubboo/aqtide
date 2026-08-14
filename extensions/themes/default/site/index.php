{layout layouts/site}

{section title}
{text site.site.home} - {$site.name}
{/section}

{section content}
<section class="aq-hero">
    <p class="aq-kicker">AqTide {$site.version}</p>
    <h1>{text site.site.welcome}</h1>
    <p>CMS + BBS + AI 的第一版可运行核心骨架已经启动。</p>
</section>

<section class="aq-grid">
    <a class="aq-card" href="{route blog.home}">
        <h2>{text blog.blog.title}</h2>
        <p>{text blog.blog.latest}</p>
    </a>

    <a class="aq-card" href="{route forum.home}">
        <h2>{text forum.forum.title}</h2>
        <p>{text forum.forum.boards}</p>
    </a>

    <a class="aq-card" href="{route ai.home}">
        <h2>{text ai.ai.title}</h2>
        <p>{text ai.ai.assistant}</p>
    </a>
</section>

{area site.home.main}
{/section}


