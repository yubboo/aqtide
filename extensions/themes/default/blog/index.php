{layout layouts/site}
{section title}{text blog.blog.title}{/section}
{section styles}<link rel="stylesheet" href="{theme-css blog}">{/section}
{section content}
<section class="aq-page aq-blog">
    <h1>{text blog.blog.title}</h1>
    <p>{text blog.blog.latest}</p>
</section>
{/section}
{section scripts}<script src="{theme-js blog}" defer></script>{/section}


