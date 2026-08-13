<!-- 文件说明：AqTide 0.1.16 Installer URL 与启动边界。 -->
# AqTide 0.1.16 Installer URL 与启动边界

## 目标

AqTide 站点入口和 Installer 必须是两个清晰的 HTTP 命名空间：

```text
/
├── 正式站点入口
├── /forum ...
├── /admin ...
└── /api ...

/install/
├── 欢迎
├── 许可
├── 环境检测
├── 数据库 / 站点配置
└── 安装完成
```

站点未安装时，正式入口不启动 Application，也不直接渲染 Installer，只进行安装状态检测并跳转 `/install/`。

## 安装完成标记

启动层使用根目录 `aq-config.php` 作为安装完成标记：

1. Installer 先准备临时配置文件；
2. 数据库连接、Schema、初始数据、管理员全部成功；
3. 最后才原子激活 `aq-config.php`；
4. 因此 `aq-config.php` 不存在时一定不能运行正式 Application。

这样避免每个 HTTP 请求为了判断“装没装”额外查询数据库，同时保证半安装状态不会提前进入首页。

## 规范 URL

```text
/                              未安装 -> 302 /install/
/install                       -> 302 /install/
/install/index.php             -> 302 /install/
/install/                      Installer 欢迎页
/install/?step=2&locale=zh-CN  许可
/install/?step=3&locale=zh-CN  环境检测
/install/?step=4&locale=zh-CN  站点配置
```

旧的：

```text
/?step=3&locale=zh-CN
```

不再承载安装器。

## 安装完成页

安装成功后会签发当前 Installer Session 绑定的随机完成令牌：

```text
/install/?step=5&locale=zh-CN&complete=<token>
```

只有同一 Session 且令牌有效时才显示安装完成页。普通已安装站点访问 `/install/` 会直接跳回 `/`。

## Web Server 边界

推荐 Web Root 始终指向：

```text
AqTide/public/
```

Apache 使用 `public/.htaccess`；Nginx / OpenResty 使用正式包根目录 `nginx.htaccess` 中的 Front Controller 示例。不存在的路径必须进入 `public/index.php`，这样 `/install/` 才能由 AqTide 启动层安全代理到根目录独立 Installer，而不会暴露 `source/`、`config/`、`storage/` 等目录。

## Progressive Enhancement

无感刷新不改变 URL 边界：

```text
Fetch / DOMParser / History API
```

只是增强 `/install/` 内部步骤切换。关闭 JavaScript 后，服务器端表单和 302 仍然使用同一套 `/install/` URL。
