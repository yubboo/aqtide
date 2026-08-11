{layout layouts/admin}

{section title}
{text admin.dashboard.title} · {$site.name}
{/section}

{section content}
<section class="aq-admin-dashboard">
    <div class="aq-admin-dashboard__intro">
        <div>
            <span class="aq-admin-eyebrow">{text admin.dashboard.system_ready}</span>
            <h1>{text admin.dashboard.welcome}，{$page.admin.user.username}</h1>
            <p>{text admin.dashboard.description}</p>
        </div>
        <div class="aq-admin-dashboard__version">
            <span>AqTide</span>
            <strong>{$site.version}</strong>
        </div>
    </div>

    <div class="aq-admin-metric-grid">
        <article class="aq-admin-metric">
            <span>{text admin.dashboard.users}</span>
            <strong>{$page.dashboard.user_count}</strong>
            <small>{text admin.dashboard.registered_users}</small>
        </article>
        <article class="aq-admin-metric">
            <span>PHP</span>
            <strong>{$page.dashboard.php_version}</strong>
            <small>{text admin.dashboard.runtime}</small>
        </article>
        <article class="aq-admin-metric">
            <span>{text admin.dashboard.database}</span>
            <strong>{$page.dashboard.database_driver}</strong>
            {if $page.dashboard.database_ok}
            <small class="is-good">{text admin.dashboard.connected}</small>
            {else}
            <small class="is-bad">{text admin.dashboard.unavailable}</small>
            {/if}
        </article>
        <article class="aq-admin-metric">
            <span>{text admin.dashboard.cache}</span>
            <strong>{$page.dashboard.cache_driver}</strong>
            {if $page.dashboard.cache_ok}
            <small class="is-good">{text admin.dashboard.available}</small>
            {else}
            <small class="is-bad">{text admin.dashboard.unavailable}</small>
            {/if}
        </article>
    </div>

    <div class="aq-admin-dashboard-grid">
        <section class="aq-admin-panel">
            <div class="aq-admin-panel__heading">
                <div>
                    <span class="aq-admin-eyebrow">Runtime</span>
                    <h2>{text admin.dashboard.runtime_capabilities}</h2>
                </div>
                <span class="aq-admin-panel__badge">PHP {$page.dashboard.php_version}</span>
            </div>

            <div class="aq-admin-capability-list">
                <div class="aq-admin-capability">
                    <div><strong>OPcache</strong><small>{text admin.dashboard.opcache_desc}</small></div>
                    {if $page.dashboard.opcache}<span class="aq-admin-state is-good">{text admin.dashboard.enabled}</span>{else}<span class="aq-admin-state is-muted">{text admin.dashboard.not_enabled}</span>{/if}
                </div>
                <div class="aq-admin-capability">
                    <div><strong>Redis</strong><small>{text admin.dashboard.redis_desc}</small></div>
                    {if $page.dashboard.redis}<span class="aq-admin-state is-good">{text admin.dashboard.installed}</span>{else}<span class="aq-admin-state is-muted">{text admin.dashboard.not_installed}</span>{/if}
                </div>
                <div class="aq-admin-capability">
                    <div><strong>Swoole</strong><small>{text admin.dashboard.swoole_desc}</small></div>
                    {if $page.dashboard.swoole}<span class="aq-admin-state is-good">{$page.dashboard.swoole}</span>{else}<span class="aq-admin-state is-muted">{text admin.dashboard.not_installed}</span>{/if}
                </div>
                <div class="aq-admin-capability">
                    <div><strong>Imagick</strong><small>{text admin.dashboard.imagick_desc}</small></div>
                    {if $page.dashboard.imagick}<span class="aq-admin-state is-good">{text admin.dashboard.installed}</span>{else}<span class="aq-admin-state is-muted">{text admin.dashboard.not_installed}</span>{/if}
                </div>
            </div>
        </section>

        <section class="aq-admin-panel">
            <div class="aq-admin-panel__heading">
                <div>
                    <span class="aq-admin-eyebrow">Security</span>
                    <h2>{text admin.dashboard.security_status}</h2>
                </div>
            </div>

            <div class="aq-admin-capability-list">
                <div class="aq-admin-capability">
                    <div><strong>{text admin.dashboard.install_directory}</strong><small>{text admin.dashboard.install_directory_desc}</small></div>
                    {if $page.dashboard.install_present}<span class="aq-admin-state is-warn">{text admin.dashboard.should_remove}</span>{else}<span class="aq-admin-state is-good">{text admin.dashboard.removed}</span>{/if}
                </div>
                <div class="aq-admin-capability">
                    <div><strong>Storage</strong><small>{text admin.dashboard.storage_desc}</small></div>
                    {if $page.dashboard.storage_writable}<span class="aq-admin-state is-good">{text admin.dashboard.writable}</span>{else}<span class="aq-admin-state is-bad">{text admin.dashboard.not_writable}</span>{/if}
                </div>
                <div class="aq-admin-capability">
                    <div><strong>{text admin.dashboard.disk_free}</strong><small>{text admin.dashboard.disk_free_desc}</small></div>
                    <span class="aq-admin-state">{$page.dashboard.disk_free}</span>
                </div>
            </div>
        </section>
    </div>

    <section class="aq-admin-next-step">
        <div>
            <span class="aq-admin-eyebrow">{$site.version}</span>
            <h2>{text admin.dashboard.foundation_complete}</h2>
            <p>{text admin.dashboard.foundation_description}</p>
        </div>
        <span class="aq-admin-next-step__tag">Auth · Session · CSRF · Rate Limit</span>
    </section>
</section>
{/section}
