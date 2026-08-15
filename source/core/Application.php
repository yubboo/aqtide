<?php
declare(strict_types=1);

namespace AqTide\Core;

use AqTide\App\Admin\Admin;
use AqTide\App\Api\Api;
use AqTide\App\Site\Site;
use AqTide\Core\Cache\Cache as CacheContract;
use AqTide\Core\Cache\FileCache;
use AqTide\Core\Cache\RedisCache;
use AqTide\Core\Database\Database;
use AqTide\Core\Data\ConnectorRegistry;
use AqTide\Core\Data\Subscription;
use AqTide\Core\Identity\Identity;
use AqTide\Core\Extension\ModuleManager;
use AqTide\Core\Extension\StoreClient;
use AqTide\Core\Extension\PackageInstaller;
use AqTide\Core\Extension\ThemeManager;
use AqTide\Core\Http\Kernel;
use AqTide\Core\Http\Request;
use AqTide\Core\Routing\Router;
use AqTide\Core\Security\Csrf;
use AqTide\Core\Security\RateLimiter;
use AqTide\Core\Setting\Settings;
use AqTide\Core\Session\Session;
use AqTide\Core\Template\Cache as TemplateCache;
use AqTide\Core\Template\Compiler;
use AqTide\Core\Template\Loader;
use AqTide\Core\Template\Runtime as TemplateRuntime;
use AqTide\Core\Template\Template;
use AqTide\Core\Theme\Assets as ThemeAssets;
use Throwable;

/**
 * AqTide Application。
 *
 * 这是系统生命周期的真正组织者。Core 只提供平台能力，
 * Forum、Blog、AI 等业务通过 ModuleManager 从外部注册。
 */
final class Application
{
    private Config $config;
    private Container $container;
    private Router $router;
    private Event $event;
    private Template $template;
    private I18n $i18n;
    private Asset $asset;
    private ThemeManager $themes;
    private ThemeAssets $themeAssets;
    private Session $session;
    private Csrf $csrf;
    private bool $booted = false;

    private function __construct(private readonly string $root)
    {
        // ===== Core 基础对象装配：开始 =====
        $this->config = new Config($root);
        date_default_timezone_set(
            (string) $this->config->get('app.timezone', 'Asia/Shanghai')
        );

        $this->container = new Container();
        $this->router = new Router();
        $this->event = new Event();
        $this->session = new Session($this->config);
        $this->csrf = new Csrf($this->session);
        $this->i18n = new I18n(
            $root,
            (string) $this->config->get('app.locale', 'zh-CN'),
            (string) $this->config->get('app.fallback_locale', 'en-US')
        );
        $this->asset = new Asset(
            (string) $this->config->get('app.version', '0.1.85')
        );

        $activeTheme = (string) $this->config->get('theme.active', 'default');
        $this->themes = new ThemeManager($root);
        $this->themeAssets = new ThemeAssets(
            $this->themes,
            $root . '/storage/cache/theme',
            (string) $this->config->get('app.version', '0.1.85'),
            (bool) $this->config->get('app.debug', false)
        );
        $loader = new Loader(
            $root,
            $activeTheme,
            $this->themes
        );
        $compiler = new Compiler($loader);
        $templateCache = new TemplateCache(
            $root . '/storage/cache/template',
            (string) $this->config->get('app.version', '0.1.45'),
            (string) $this->config->get('runtime.template_compiler_version', '0.1'),
            (bool) $this->config->get('app.debug', false)
        );
        $runtime = new TemplateRuntime(
            $this->i18n,
            $this->asset,
            $this->router,
            $this->event,
            $this->csrf,
            $this->themeAssets,
            $activeTheme
        );
        $this->template = new Template(
            $loader,
            $compiler,
            $templateCache,
            $runtime
        );
        // ===== Core 基础对象装配：结束 =====

        // ===== 容器稳定服务注册：开始 =====
        $this->container->set(Config::class, $this->config);
        $this->container->set(Router::class, $this->router);
        $this->container->set(Event::class, $this->event);
        $this->container->set(I18n::class, $this->i18n);
        $this->container->set(Asset::class, $this->asset);
        $this->container->set(ThemeManager::class, $this->themes);
        $this->container->set(ThemeAssets::class, $this->themeAssets);
        $this->container->set(Session::class, $this->session);
        $this->container->set(Csrf::class, $this->csrf);
        $this->container->set(Template::class, $this->template);
        $this->container->set(Logger::class, new Logger($root));
        $this->container->singleton(
            Database::class,
            fn (): Database => new Database($this->config)
        );
        $this->container->set(ConnectorRegistry::class, new ConnectorRegistry());
        $this->container->singleton(
            StoreClient::class,
            fn (): StoreClient => new StoreClient($this->config)
        );
        $this->container->singleton(
            PackageInstaller::class,
            fn (): PackageInstaller => new PackageInstaller(
                $this->root,
                $this->config,
                $this->extensionStore()
            )
        );
        $this->container->singleton(
            Identity::class,
            fn (): Identity => new Identity($this->database())
        );
        $this->container->singleton(
            Subscription::class,
            fn (): Subscription => new Subscription($this->database())
        );
        $this->container->singleton(
            Settings::class,
            fn (): Settings => new Settings($this->database(), $this->config)
        );
        $this->container->singleton(
            CacheContract::class,
            function (): CacheContract {
                $driver = (string) $this->config->get('cache.driver', 'file');
                if ($driver === 'redis') {
                    return new RedisCache(
                        (string) $this->config->get('cache.redis.host', '127.0.0.1'),
                        (int) $this->config->get('cache.redis.port', 6379),
                        1.5,
                        (string) $this->config->get('cache.redis.password', ''),
                        (int) $this->config->get('cache.redis.database', 0),
                        (string) $this->config->get('cache.prefix', 'aqtide:')
                    );
                }

                return new FileCache($this->root . '/storage/cache/data');
            }
        );
        $this->container->singleton(
            RateLimiter::class,
            fn (): RateLimiter => new RateLimiter($this->cache())
        );
        // ===== 容器稳定服务注册：结束 =====
    }

    public static function create(string $root): self
    {
        return new self(rtrim($root, '/'));
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        // 已安装站点以数据库设置为准；未安装或数据库暂不可用时安全回退到实例配置。
        $this->applyPersistedLocale();

        // ===== 长驻应用注册：开始 =====
        Site::register($this);
        Admin::register($this);
        Api::register($this);
        // ===== 长驻应用注册：结束 =====

        // ===== 官方业务模块注册：开始 =====
        $moduleManager = new ModuleManager($this->root);
        $moduleManager->boot($this);
        $this->container->set(ModuleManager::class, $moduleManager);
        // ===== 官方业务模块注册：结束 =====

        $this->booted = true;
    }

    public function run(): void
    {
        $this->boot();

        $request = Request::capture();
        $response = (new Kernel($this->router))->handle($request);
        $response->send();
    }

    public function root(): string
    {
        return $this->root;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function router(): Router
    {
        return $this->router;
    }

    /**
     * 返回统一数据库入口。
     */
    public function database(): Database
    {
        $database = $this->container->get(Database::class);
        if (!$database instanceof Database) {
            throw new \RuntimeException('数据库服务注册无效。');
        }

        return $database;
    }

    /**
     * 返回统一身份服务。
     */
    public function identity(): Identity
    {
        $identity = $this->container->get(Identity::class);
        if (!$identity instanceof Identity) {
            throw new \RuntimeException('统一身份服务注册无效。');
        }

        return $identity;
    }

    /**
     * 返回数据订阅 / Outbox 服务。
     */
    public function dataSubscriptions(): Subscription
    {
        $subscription = $this->container->get(Subscription::class);
        if (!$subscription instanceof Subscription) {
            throw new \RuntimeException('数据订阅服务注册无效。');
        }

        return $subscription;
    }

    /**
     * 返回外部数据连接器注册中心。
     */
    public function dataConnectors(): ConnectorRegistry
    {
        $registry = $this->container->get(ConnectorRegistry::class);
        if (!$registry instanceof ConnectorRegistry) {
            throw new \RuntimeException('数据连接器注册中心无效。');
        }

        return $registry;
    }

    /**
     * 返回受控的站点设置平台。
     */
    public function settings(): Settings
    {
        $settings = $this->container->get(Settings::class);
        if (!$settings instanceof Settings) {
            throw new \RuntimeException('站点设置服务注册无效。');
        }

        return $settings;
    }


    /**
     * 返回 AqTideEC 扩展目录客户端。
     */
    public function extensionStore(): StoreClient
    {
        $store = $this->container->get(StoreClient::class);
        if (!$store instanceof StoreClient) {
            throw new \RuntimeException('AEC StoreClient 服务注册无效。');
        }
        return $store;
    }

    /**
     * 返回 AEC Package 安装器。
     */
    public function packageInstaller(): PackageInstaller
    {
        $installer = $this->container->get(PackageInstaller::class);
        if (!$installer instanceof PackageInstaller) {
            throw new \RuntimeException('AEC PackageInstaller 服务注册无效。');
        }
        return $installer;
    }

    /**
     * 返回统一站点 Session。
     */
    public function session(): Session
    {
        return $this->session;
    }

    /**
     * 返回统一 CSRF 服务。
     */
    public function csrf(): Csrf
    {
        return $this->csrf;
    }

    /**
     * 返回统一缓存入口。
     */
    public function cache(): CacheContract
    {
        $cache = $this->container->get(CacheContract::class);
        if (!$cache instanceof CacheContract) {
            throw new \RuntimeException('缓存服务注册无效。');
        }

        return $cache;
    }

    /**
     * 返回统一限流服务。
     */
    public function rateLimiter(): RateLimiter
    {
        $rateLimiter = $this->container->get(RateLimiter::class);
        if (!$rateLimiter instanceof RateLimiter) {
            throw new \RuntimeException('限流服务注册无效。');
        }

        return $rateLimiter;
    }

    public function events(): Event
    {
        return $this->event;
    }

    public function i18n(): I18n
    {
        return $this->i18n;
    }

    /**
     * 返回核心静态资源 URL 生成器。
     *
     * 仅限 Core 与 App 使用；主题仍通过 AqTpl 的 asset 指令访问资源。
     */
    public function asset(): Asset
    {
        return $this->asset;
    }

    public function themes(): ThemeManager
    {
        return $this->themes;
    }

    public function themeAssets(): ThemeAssets
    {
        return $this->themeAssets;
    }

    public function template(): Template
    {
        return $this->template;
    }

    /**
     * 生成 Theme 可见的公共只读 Context。
     *
     * @return array<string, mixed>
     */
    public function publicContext(array $page = []): array
    {
        $siteSettings = $this->siteSettings();

        $context = [
            'site' => [
                'name' => $siteSettings['site.name'] ?? (string) $this->config->get('app.name', 'AqTide'),
                'url' => $siteSettings['site.url'] ?? (string) $this->config->get('site.url', ''),
                'auth_footer_url' => $siteSettings['site.auth_footer_url'] ?? '',
                'version' => (string) $this->config->get('app.version', '0.1.85'),
            ],
            'user' => [
                'logged_in' => false,
                'name' => '',
                'email' => '',
                'role' => '',
                'role_label' => '',
                'can_access_admin' => false,
                'can_reply' => false,
                'logout_route' => 'user.logout',
            ],
            'locale' => [
                'code' => $this->i18n->locale(),
            ],
            'page' => $page,
            'theme' => [
                'id' => (string) $this->config->get('theme.active', 'default'),
            ],
        ];

        // 模块可以在 Core 已建立的最小上下文上补充自己的登录态；主题不直接读取模块服务。
        foreach ($this->events()->dispatch('public.context', $context) as $extension) {
            if (is_array($extension)) {
                $context = $extension;
            }
        }

        return $context;
    }

    private function applyPersistedLocale(): void
    {
        $locale = $this->siteSettings()['site.locale'] ?? '';
        if ($locale === '') {
            return;
        }

        try {
            $this->i18n->setLocale($locale);
        } catch (Throwable) {
            // 设置表异常或旧数据语言无效时继续使用实例配置的默认语言。
        }
    }

    /**
     * @return array<string, string>
     */
    private function siteSettings(): array
    {
        try {
            return $this->settings()->values();
        } catch (Throwable) {
            return [];
        }
    }
}
