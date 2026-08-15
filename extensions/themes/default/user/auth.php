{layout layouts/auth}

{section title}
{if $page.auth_mode == 'register'}{text user.auth.register_title}{else}{text user.auth.login_title}{/if} - {$site.name}
{/section}

{section content}
<section class="aq-page aq-auth-page">
    <a class="aq-auth-top-link" href="{if $page.auth_mode == 'register'}{route user.login}{else}{route user.register}{/if}">
        {if $page.auth_mode == 'register'}{text user.auth.login}{else}{text user.auth.register}{/if}
    </a>
    <div class="aq-auth">
        <div class="aq-auth__intro">
            <p class="aq-kicker">AqTide</p>
            {if $page.auth_mode == 'register'}
            <h1>{text user.auth.register_title}</h1>
            <p>{text user.auth.register_description}</p>
            {else}
            <h1>{text user.auth.login_title}</h1>
            <p>{text user.auth.login_description}</p>
            {/if}
        </div>

        {if $page.auth_error != ''}
        <div class="aq-auth__error" role="alert">{$page.auth_error}</div>
        {/if}

        {if $page.auth_mode == 'register'}
        <form class="aq-auth__form" method="post" action="{route user.register.submit}" autocomplete="on">
            {csrf}
            <label>
                <span>{text user.auth.username}</span>
                <input type="text" name="username" value="{$page.auth_username}" autocomplete="username" minlength="2" maxlength="64" required>
            </label>
            <label>
                <span>{text user.auth.email}</span>
                <input type="email" name="email" value="{$page.auth_email}" autocomplete="email" maxlength="191" required>
            </label>
            <label>
                <span>{text user.auth.password}</span>
                <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="128" required>
            </label>
            <label>
                <span>{text user.auth.password_confirmation}</span>
                <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="128" required>
            </label>
            <button class="aq-auth__submit" type="submit">{text user.auth.register_submit}</button>
            <p class="aq-auth__switch">{text user.auth.have_account} <a href="{route user.login}">{text user.auth.login}</a></p>
        </form>
        {else}
        <form class="aq-auth__form" method="post" action="{route user.login.submit}" autocomplete="on">
            {csrf}
            <label>
                <span>{text user.auth.login_field}</span>
                <input type="text" name="login" value="{$page.auth_login}" autocomplete="username" maxlength="191" required autofocus>
            </label>
            <label>
                <span>{text user.auth.password}</span>
                <input type="password" name="password" autocomplete="current-password" maxlength="128" required>
            </label>
            <button class="aq-auth__submit" type="submit">{text user.auth.login_submit}</button>
            <p class="aq-auth__switch">{text user.auth.no_account} <a href="{route user.register}">{text user.auth.register}</a></p>
        </form>
        {/if}
    </div>
</section>
{/section}
