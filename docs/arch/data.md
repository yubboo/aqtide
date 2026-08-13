<!-- 文件说明：AqTide 0.1.12 数据平台基础。 -->
# AqTide 0.1.12 数据平台基础

## 目标

0.1.12 开始把“数据库可移植、统一身份、数据交换/订阅”拆成独立平台能力。后续后台的数据中心、Discuz/UCenter 导入、WordPress 导入、跨 AqTide 单点登录，都必须复用这一层，不能各自再写一套数据库与同步逻辑。

## Core 新边界

```text
source/core/
├── database/
│   ├── Adapter.php
│   ├── Migration.php
│   ├── Transfer.php
│   └── migrations/0.1.12.php
├── data/
│   ├── Connector.php
│   ├── ConnectorRegistry.php
│   └── Subscription.php
└── identity/
    └── Identity.php
```

### Database

- `Migration.php` 不再硬编码只执行 `0.1.0.php`，会按版本顺序读取全部 Core Migration，并通过 `aq_migrations` 记录已执行版本。
- Module 继续只维护 `schema.php`；Migration 同时记录 `module:<name>` 与模块 Schema 版本。
- `Transfer.php` 在跨数据库搬迁前先把源库、目标库升级到当前 Schema，跳过目标端自己的 `migrations` 历史，并继续保留主键、行数与 SHA-256 内容摘要验证。
- 数据库转换任务写入 `aq_data_transfer_jobs`，后续后台“数据库转换”页面直接读取这一份历史。

### Identity

`Identity.php` 当前提供两个最小稳定能力：

1. 注册外部应用：生成 `app_key` 与一次性明文 Secret，数据库只保存 Secret Hash；
2. 外部身份映射：`provider + external_id -> AqTide user_id`。

这为后续 OAuth2 / OIDC / SSO、多个 AqTide 站点共用身份中心、Discuz/UCenter 用户映射提供基础，但 0.1.12 **尚未实现完整 OAuth2/OIDC 服务器**。

数据表：

```text
aq_identity_apps
aq_identity_links
```

### Data Subscription / Outbox

`Subscription.php` 不自动把所有内部 Event 暴露出去。业务模块只有显式调用 `publish()` 的 Topic 才会进入 Outbox，避免敏感内部事件被无意同步。

当前能力：

- 创建 Topic 订阅；
- `*` 全局订阅；
- 发布 JSON Payload；
- 写入 `aq_data_outbox`；
- 读取待处理 Outbox；
- 成功确认；
- 失败重试，5 次后进入 failed。

数据表：

```text
aq_data_subscriptions
aq_data_outbox
```

后续 Search、AI 索引、外部 Connector、Webhook/Queue 都可以消费同一 Outbox。

### Connector

`Connector.php` / `ConnectorRegistry.php` 只定义第三方系统接入边界：

```text
第三方系统
    ↓
Connector
    ↓
AqTide 标准导入模型（后续版本）
    ↓
AqTide Service
```

Discuz / UCenter、WordPress 等具体连接器不会把历史表字段写进 Core。

0.1.12 只建立 Connector 契约和注册中心，**还没有声称已完成 Discuz/UCenter 实际导入**。后续具体 Connector 必须在真实源数据环境单独测试。

## CLI

升级已安装站点数据库结构：

```bash
php bin/aqtide database:upgrade
```

创建统一身份外部应用：

```bash
php bin/aqtide identity:app:create --name="Forum App" --callback="https://forum.example.com/callback"
```

查看外部应用：

```bash
php bin/aqtide identity:app:list
```

绑定外部身份：

```bash
php bin/aqtide identity:link --user=1 --provider=legacy-system --external-id=10001 --external-username=demo
```

创建数据订阅：

```bash
php bin/aqtide data:subscription:add --name="Search Index" --topic=forum.thread.created --target=search-index
```

查看订阅：

```bash
php bin/aqtide data:subscription:list
```

开发验证发布：

```bash
php bin/aqtide data:publish --topic=forum.thread.created --json='{"thread_id":100}'
```

查看已注册 Connector：

```bash
php bin/aqtide data:connector:list
```

## 后台 UI 的后续边界

未来后台建议放在：

```text
系统与安全
└── 数据中心
    ├── 数据库
    │   ├── 当前数据库
    │   ├── 数据库转换
    │   └── 迁移历史
    ├── 数据交换
    │   ├── 导入
    │   ├── 导出
    │   ├── 数据订阅
    │   └── 外部连接器
    └── 统一身份
        ├── 外部应用
        ├── 账号映射
        └── 单点登录
```

后台只做可视化编排，不允许重新实现一套数据库迁移、身份映射或数据订阅逻辑。
