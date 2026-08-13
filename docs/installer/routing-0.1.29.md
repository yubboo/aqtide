<!-- 文件说明：AqTide 0.1.29 Installer 路由兼容。 -->
# AqTide 0.1.29 Installer 路由兼容

正式 Web Root 指向 `public/`。公开动作 URL 不使用 `.php` 后缀：

- `POST /install/setup` → 内部 `install/setup-config.php`
- `GET /install/progress` → 内部 `install/progress.php`
- `POST /install/cleanup` → 内部 `install/cleanup.php`

原因：1Panel / OpenResty / Nginx 常见配置包含 `location ~ \.php$`。如果公开 URL 直接写成 `/install/setup-config.php`，Nginx 可能绕过 front controller 并寻找 `public/install/setup-config.php`，造成 404/502，浏览器只能停在本地初始 1%。无扩展名动作路由统一落入 `location /`，再由 `public/index.php` 做安装状态和安全分流。
