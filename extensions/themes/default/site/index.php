{layout layouts/site}
{section title}{$site.name}{/section}
{section styles}<link rel="stylesheet" href="{theme-css site}">{/section}
{section scripts}<script src="{theme-js site}" defer></script>{/section}
{section content}
<div class="aq-home-page">
    {* ==================== 开始：首页大屏入口 ==================== *}
    <section class="aq-home__hero">
        <img class="aq-home__hero-image" src="{theme-static images/home-hero.jpg}" alt="">
        <div class="aq-home__hero-shade" aria-hidden="true"></div>
        <div class="aq-shell aq-home__hero-inner">
            <h1>{$site.name}</h1>
            <p class="aq-home__intro">{text site.site.home_intro}</p>
            <a class="aq-home__scroll" href="#aq-home-content">
                <span class="aq-home__scroll-label">{text site.site.home_scroll_hint}</span>
                <span class="aq-home__scroll-icon" aria-hidden="true"></span>
            </a>
        </div>
    </section>
    {* ==================== 结束：首页大屏入口 ==================== *}

    {* ==================== 开始：首页内容门户 ==================== *}
    <section class="aq-home__content aq-shell" id="aq-home-content">
        <header class="aq-home__section-heading">
            <div>
                <p class="aq-home__section-kicker">{text site.site.home_section_kicker}</p>
                <h2>{text site.site.home_section_title}</h2>
            </div>
            <p>{text site.site.home_section_description}</p>
        </header>

        <div class="aq-home__portal-grid">
            <div class="aq-home__feeds">
                <section class="aq-home__feed" aria-labelledby="aq-home-blog-title">
                    <div class="aq-home__feed-heading">
                        <div>
                            <p class="aq-home__section-kicker">BLOG</p>
                            <h3 id="aq-home-blog-title">{text blog.blog.title}</h3>
                        </div>
                        <a href="{route blog.home}">{text site.site.home_view_all}<span aria-hidden="true">↗</span></a>
                    </div>
                    <div class="aq-home__post-list">
                        <!--{loop $home.blog_posts as $post}-->
                        <article class="aq-home__post-card">
                            <div class="aq-home__post-card-top">
                                <span class="aq-home__post-number">{if $loop.index0 < 9}0{/if}{$loop.index}</span>
                                <span class="aq-home__post-date">{$post.published_at}</span>
                            </div>
                            <h4><a href="{route blog.home}">{$post.title}</a></h4>
                            {if $post.excerpt != ''}<p>{$post.excerpt}</p>{/if}
                            <span class="aq-home__post-author">{$post.author_name}</span>
                        </article>
                        {empty}
                        <p class="aq-home__empty">{text site.site.home_empty_blog}</p>
                        <!--{/loop}-->
                    </div>
                </section>

                <section class="aq-home__feed" aria-labelledby="aq-home-forum-title">
                    <div class="aq-home__feed-heading">
                        <div>
                            <p class="aq-home__section-kicker">FORUM</p>
                            <h3 id="aq-home-forum-title">{text forum.forum.title}</h3>
                        </div>
                        <a href="{route forum.home}">{text site.site.home_view_all}<span aria-hidden="true">↗</span></a>
                    </div>
                    <div class="aq-home__thread-list">
                        <!--{loop $home.forum_threads as $thread}-->
                        <article class="aq-home__thread-card">
                            <div class="aq-home__thread-icon" aria-hidden="true">↗</div>
                            <div>
                                <h4><a href="{route forum.home}">{$thread.title}</a></h4>
                                <p>{$thread.forum_name} · {$thread.author_name}</p>
                            </div>
                            <div class="aq-home__thread-stats">
                                <strong>{$thread.reply_count}</strong>
                                <span>{text site.site.home_replies}</span>
                            </div>
                        </article>
                        {empty}
                        <p class="aq-home__empty">{text site.site.home_empty_forum}</p>
                        <!--{/loop}-->
                    </div>
                </section>
            </div>

            <aside class="aq-home__sidebar">
                <section class="aq-home__sidebar-card aq-home__sidebar-card--account">
                    <p class="aq-home__section-kicker">ACCOUNT</p>
                    <h3>{text site.site.home_account_title}</h3>
                    <p>{text site.site.home_account_description}</p>
                    <div class="aq-home__account-actions">
                        <a href="{route user.login}">{text site.site.home_account_login}</a>
                        <a href="{route user.register}">{text site.site.home_account_register}</a>
                    </div>
                </section>
                <a class="aq-home__sidebar-card aq-home__sidebar-card--ai" href="{route ai.home}">
                    <p class="aq-home__section-kicker">AI</p>
                    <h3>AqTide AI <span aria-hidden="true">↗</span></h3>
                    <p>{text site.site.home_ai_description}</p>
                </a>
                <section class="aq-home__sidebar-note">
                    <p class="aq-home__section-kicker">AqTide</p>
                    <p>{text site.site.home_feature_description}</p>
                </section>
            </aside>
        </div>

        {area site.home.main}
    </section>
    {* ==================== 结束：首页内容门户 ==================== *}
</div>
{/section}
