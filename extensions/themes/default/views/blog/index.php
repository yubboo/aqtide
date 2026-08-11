{layout layouts/site}
{section title}{text blog.blog.title}{/section}
{section styles}<link rel="stylesheet" href="{asset css/blog.css}">{/section}
{section content}
<section class="aq-page aq-blog">
    <h1>{text blog.blog.title}</h1>
    <p>{text blog.blog.latest}</p>
</section>
{/section}
{section scripts}<script src="{asset js/blog.js}" defer></script>{/section}
