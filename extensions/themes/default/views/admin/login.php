{layout layouts/admin}

{section title}
{text admin.admin.login_title} · {$site.name}
{/section}

{section content}
<section class="aq-admin-login-card" aria-labelledby="admin-login-title">
    <div class="aq-admin-login-card__brand">
        <span class="aq-admin-login-card__mark" aria-hidden="true">A</span>
        <div>
            <span class="aq-admin-eyebrow">AqTide</span>
            <strong>{$site.name}</strong>
        </div>
    </div>

    <div class="aq-admin-login-card__heading">
        <h1 id="admin-login-title">{text admin.admin.login_title}</h1>
        <p>{text admin.admin.login_description}</p>
    </div>

    {if $page.form.error}
    <div class="aq-admin-alert aq-admin-alert--error" role="alert">
        {$page.form.error}
    </div>
    {/if}

    <form class="aq-admin-login-form" method="post" action="{route admin.login}" data-admin-login-form>
        {csrf}

        <label class="aq-admin-field">
            <span>{text admin.admin.login_account}</span>
            <input
                name="login"
                type="text"
                value="{$page.form.login}"
                maxlength="191"
                autocomplete="username"
                inputmode="email"
                required
                autofocus
            >
        </label>

        <label class="aq-admin-field">
            <span>{text admin.admin.login_password}</span>
            <input
                name="password"
                type="password"
                maxlength="128"
                autocomplete="current-password"
                required
            >
        </label>

        <button class="aq-admin-primary-button" type="submit" data-admin-login-submit>
            <span>{text admin.admin.login_submit}</span>
        </button>
    </form>

    <div class="aq-admin-login-card__footer">
        <span>{text admin.admin.login_security_hint}</span>
        <a href="{route site.home}">{text admin.admin.back_site}</a>
    </div>
</section>
{/section}
