{layout layouts/site}
{section title}{$thread.title}{/section}
{section styles}<link rel="stylesheet" href="{theme-css forum}">{/section}
{section content}
<section class="aq-page aq-thread">
    <header>
        <h1>{$thread.title}</h1>
        {embedview forum/thread-meta}
    </header>

    <article class="aq-content">
        {$thread.content|safe}
    </article>

    {hook forum.thread.after}

    <section class="aq-replies">
        <!--{loop $posts as $post}-->
            {view forum/post-item}
        {empty}
            <p>{text forum.reply.empty}</p>
        <!--{/loop}-->
    </section>
</section>
{/section}
