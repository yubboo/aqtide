# AqTide 0.1.16 审核记录

## 本版本审核重点

- 站点根 URL 与 Installer URL 完全分离。
- 未安装站点无法启动正式 Application。
- Installer 规范路径固定为 `/install/`。
- 安装后不能普通重复进入 Installer。
- 无感导航不能重新生成根目录 `?step=` URL。
- Nginx / OpenResty 正式包包含统一入口示例。

## 自动检查

执行：

```bash
php tools/audit.php
```

检查项：

```text
源码规范
i18n 一致性
AqTpl 编译
Installer Smoke Test
Installer HTTP 路由
数据库可移植性
数据平台基础
AEC 扩展中心客户端
UI 设计工程
Application Smoke
AqTpl Security
```

其中 `tests/installer-routing.php` 会启动临时 PHP HTTP Server，真实请求并验证：

```text
未安装 GET /                  -> 302 /install/
未安装 GET /?step=3           -> 302 /install/
GET /install                  -> 302 /install/
GET /install/index.php?...    -> 302 /install/?...
GET /install/                 -> 200 Installer
GET /install/?step=2          -> 200 Installer
GET /install/static/*.css     -> 200
已安装 GET /install/          -> 302 /
```

## 真实环境说明

本审核验证 AqTide 自身 HTTP 分流与 PHP Front Controller 行为。Nginx / OpenResty 是否把不存在的 URL 交给 `public/index.php` 仍取决于部署配置，因此正式包同步提供 `nginx.htaccess` 示例。1Panel / OpenResty 实机需要确认对应站点已经启用等价的 `try_files` 规则。
