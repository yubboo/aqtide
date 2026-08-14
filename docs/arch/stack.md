<!-- 文件说明：AqTide 0.1.12 技术栈。 -->
# AqTide 0.1.12 技术栈

- 后端：PHP 8.2+，严格类型。
- 数据库：MySQL / MariaDB（PDO MySQL）与 PostgreSQL（PDO PgSQL）；Installer 按服务器驱动开放选项。
- Autoload：AqTide 自研 Namespace Loader；第三方包可由 Composer 管理。
- HTTP：自研 Request / Response / Kernel / Middleware 基线。
- Router：自研命名路由与路径参数匹配。
- Cache：File Cache + Redis Adapter；Installer 可选 Redis 并写入实例配置。
- Session/Auth：Core 底层边界，用户业务归 User Module。
- Security：CSRF、输出转义、加密、验证、限流接口、安全文件路径。
- i18n：PHP Array 唯一人工维护源；zh-CN / zh-TW / en-US 完全同构。
- Template：AqTpl，自研安全编译式模板引擎。
- Template Cache：PHP 编译缓存 + Dependency Metadata + OPcache。
- Theme：默认主题使用 `default_*.json`（标准示例 `default_aqtide.json`），主题根目录直接按 `common/`、`forum/`、`site/` 等模板能力分类，并配合 `static/images/`、`static/fonts/`、按能力分类的 `static/css/`、`static/js/`、`units/`、`presets/` 与 `i18n/`；主题编译缓存位于 `storage/cache/theme/css/`。
- Visual：AqUnit + Preset + AqDIY Area，后续共用 AqUnit Document。
- Static：唯一 `public/static/`，CSS / JS / Image / Font / Vendor。
- Queue：文件队列基础接口，后续接持久 Worker。
- CLI：`php bin/aqtide`。
- Installer：根目录独立 `/install/`，可物理删除。
- Updater：`source/core/update/` 常驻升级体系。
- 生产优化：OPcache、ClassMap、配置缓存、路由缓存、AqTpl 预编译。


## 0.1.11 数据库可移植层

- `source/core/database/Adapter.php`：统一 MySQL / MariaDB / PostgreSQL 驱动差异。
- `source/core/database/Schema.php` + `Migration.php`：同一逻辑 Schema 编译到不同数据库。
- `source/core/database/Transfer.php`：跨数据库数据复制、行数与内容摘要验证。
- `php bin/aqtide database:migrate`：开发/运维侧数据库迁移与可选配置激活入口。

## 0.1.12 数据平台与统一身份基础

- `source/core/identity/Identity.php`：外部应用注册、Secret Hash 与外部身份映射。
- `source/core/data/Connector.php` + `ConnectorRegistry.php`：第三方数据源统一接入边界。
- `source/core/data/Subscription.php`：数据订阅 / Outbox 持久化与失败重试。
- `source/core/database/migrations/0.1.12.php`：数据平台系统表。
- `Migration.php`：按版本执行全部 Core / Module Schema，并记录已执行版本。
- `Transfer.php`：跨库转换继续复用 Adapter，并记录转换历史。
