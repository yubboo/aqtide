{layout layouts/site}
{section title}{text forum.forum.title}{/section}
{section styles}<link rel="stylesheet" href="{asset css/forum.css}">{/section}
{section content}
<section class="aq-page aq-forum">
    <h1>{text forum.forum.title}</h1>
    <p>{text forum.thread.empty}</p>
    {area forum.home.main}
</section>
{/section}
{section scripts}<script src="{asset js/forum.js}" defer></script>{/section}
