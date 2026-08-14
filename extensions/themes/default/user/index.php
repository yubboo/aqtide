{layout layouts/site}
{section title}{text user.user.title}{/section}
{section content}
<section class="aq-page">
    {if $user.logged_in}
    <div class="aq-content aq-profile">
        <p class="aq-kicker">{text user.profile.title}</p>
        <h1>{$user.name}</h1>
        <dl class="aq-profile__details">
            <div>
                <dt>{text user.user.username}</dt>
                <dd>{$user.name}</dd>
            </div>
            <div>
                <dt>{text user.menu.email}</dt>
                <dd>{$user.email}</dd>
            </div>
            <div>
                <dt>{text user.menu.role}</dt>
                <dd>{$user.role_label}</dd>
            </div>
        </dl>
        {if $user.can_access_admin}
        <a class="aq-profile__admin-link" href="{route admin.home}">{text user.menu.administration}</a>
        {/if}
    </div>
    {else}
    <div class="aq-content aq-profile">
        <h1>{text user.user.title}</h1>
        <p>{text user.menu.sign_in_to_view}</p>
        <a class="aq-profile__admin-link" href="{route user.login}">{text user.auth.login}</a>
    </div>
    {/if}
</section>
{/section}


