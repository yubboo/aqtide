<!-- 文件说明：AqTide 正式部署。 -->
# AqTide 正式部署

## 发布包内容

正式发布包仅包含运行所需的 PHP 代码、前台主题、安装器和已编译的 Vue 后台资源 `public/static/admin/`。

发布包明确不包含以下开发或实例数据：

- `admin/` Vue 源码、`admin/node_modules/` 与 `.env.local`；
- 根目录 `node_modules/`、Git 元数据、测试和构建工具；
- `aq-config.php`、缓存、日志、会话、队列、上传和私有存储数据。

## 生成发布包

先在开发机完成 Vue 生产构建，再执行发布脚本：

```powershell
Set-Location H:\phpstudy_pro\WWW\aqtide.cc\admin
npm ci
npm run build

Set-Location ..
 .\tools\package-release.ps1 -Version 0.1.85
```

脚本会生成：

```text
build/AqTide-0.1.85-release.zip
build/AqTide-0.1.85-release.zip.sha256
```

## 服务器部署

1. 校验 ZIP 的 SHA-256 后解压到站点目录。
2. 将 Web Root 指向解压目录的 `public/`，不要指向项目根目录、`source/`、`storage/` 或 `install/`。
3. 让 PHP 运行用户拥有 `storage/` 的读写权限。
4. 新站：复制 `aq-config-sample.php` 为 `aq-config.php`，填入数据库与站点密钥，再访问 `/install/`。
5. 已有站：保留已有的 `aq-config.php`、`storage/private/`、`storage/uploads/` 与其他运行数据；仅覆盖程序文件，随后清理缓存。

Vue 后台在发布包中已编译完成，默认入口是 `/aq-admin`。生产服务器无需 Node.js、npm、Vite 或 `admin/` 源码目录。
