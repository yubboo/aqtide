# AqTide 0.1.12 代码审核结果

审核日期：2026-08-10

## 自动审核

- 源码规范：通过。
- i18n：59 个语言文件结构一致。
- AqTpl：25 个 View 编译通过。
- Installer Smoke Test：通过。
- 数据库可移植性：通过。
- 数据平台基础：通过。
- UI 设计工程：通过。
- Application Smoke Test：通过。
- AqTpl 安全测试：通过。

## 本版本新增审核范围

- `0.1.12.php` 数据平台 Schema 可同时编译为 MySQL/MariaDB 与 PostgreSQL DDL。
- `Identity`、`Subscription`、`ConnectorRegistry` 已进入 Application 稳定服务容器。
- ConnectorRegistry 对 ID、能力声明和重复注册进行校验。
- `Migration` 会扫描全部 Core Migration，并记录 Core / Module 已执行版本。
- `Transfer` 跨库搬迁跳过目标端自己的 migrations 记录，并保留行数 / 内容摘要验证。

## 未虚报的测试边界

当前审核环境没有同时提供真实 MySQL、PostgreSQL、Redis、Discuz/UCenter 数据源，因此：

- PostgreSQL ↔ MySQL 大规模真实数据 E2E 搬迁仍需真实双数据库环境验证；
- OAuth2/OIDC / SSO 尚未实现；
- Discuz/UCenter、WordPress Connector 尚未实现真实导入；
- Outbox 当前完成持久化与重试状态机，外部 Worker/Webhook 消费器后续开发。

这些能力不会在 0.1.12 中标记为“已完成”。
