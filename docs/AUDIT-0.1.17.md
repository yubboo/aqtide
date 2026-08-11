# AqTide 0.1.17 审核记录

本版本重点审核 Installer 重复安装保护：

- 不存在 `complete=SessionToken` 完成页例外。
- 最终配置写入只允许 `/install/setup-config.php`。
- `aq-config.php` 存在时 Installer 整个命名空间退出。
- `install.lock` 存在而配置丢失时进入恢复态，不重新开放安装器。
- `installation_id` 同时进入配置、安装锁与数据库设置。
- 最终安装 POST 使用原生请求，不通过 Fetch 自动重放。
- 已安装后 Installer 静态资源停止公开。

自动审核命令：

```bash
php tools/audit.php
```

真实 MySQL / MariaDB / PostgreSQL 安装仍需在具有对应 PDO 服务的部署环境完成 E2E。
