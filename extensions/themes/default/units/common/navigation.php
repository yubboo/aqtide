<nav class="aq-nav" aria-label="主导航">
    <div class="aq-nav__links">
        <a href="{route site.home}">{text site.navigation.home}</a>
        <a href="{route blog.home}">{text site.navigation.blog}</a>
        <a href="{route forum.home}">{text site.navigation.forum}</a>
        <a href="{route ai.home}">{text site.navigation.ai}</a>
    </div>

    {* 当前用户菜单：悬停或键盘聚焦时展示个人中心与授权范围内的后台入口。 *}
    <!--{if $user.logged_in}-->
    <div class="aq-user-menu">
        <button class="aq-user-menu__trigger" type="button" aria-haspopup="true" aria-label="{text user.menu.account}">
            <span class="aq-user-avatar" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="8" r="4"></circle><path d="M4.5 21a7.5 7.5 0 0 1 15 0"></path></svg>
            </span>
            <span class="aq-user-menu__name">{$user.name}</span>
        </button>

        <div class="aq-user-menu__panel">
            <div class="aq-user-menu__panel-card">
                <div class="aq-user-menu__identity">
                    <strong>{$user.name}</strong>
                    <span>{$user.role_label}</span>
                </div>
                <a href="{route user.home}">{text user.menu.profile}</a>
                <!--{if $user.can_access_admin}-->
                <a class="aq-user-menu__admin-link" href="{route admin.home}">
                    <span>{text user.menu.administration}</span>
                    <small>{text user.menu.administration_hint}</small>
                </a>
                <!--{/if}-->
                <!--{if $user.logout_route == 'user.logout'}-->
                <form method="post" action="{route user.logout}">
                    {csrf}
                    <button type="submit">{text user.auth.logout}</button>
                </form>
                <!--{else}-->
                <form method="post" action="{route admin.logout}">
                    {csrf}
                    <button type="submit">{text user.auth.logout}</button>
                </form>
                <!--{/if}-->
            </div>
        </div>
    </div>
    <!--{else}-->
    <a class="aq-user-menu__trigger aq-user-menu__trigger--guest" href="{route user.login}" aria-label="{text user.auth.login}">
        <span class="aq-user-avatar" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="8" r="4"></circle><path d="M4.5 21a7.5 7.5 0 0 1 15 0"></path></svg>
        </span>
        <span>{text user.auth.login}</span>
    </a>
    <!--{/if}-->
</nav>
