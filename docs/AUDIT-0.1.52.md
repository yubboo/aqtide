# AqTide 0.1.52 审核记录

## 本版本范围

- Vue 后台 SPA 壳、管理员登录与同源 Session 恢复。
- Dashboard API、权限驱动菜单与可配置后台入口。
- Settings Platform 的受控读取、校验和保存。

## 安全边界

- 浏览器不保存访问令牌；后台身份始终由同源 Cookie Session 确认。
- 所有写操作均要求 CSRF；菜单可见性不是授权依据，Dashboard 和 Settings API 会再次验证权限。
- 设置服务仅接受已声明的键，站点地址限 HTTP/HTTPS，禁止未声明字段写入设置表。

## 验证

- `php tools/check-architecture.php`
- `php tools/check-source.php`
- `php tests/admin-auth.php`
- `php tests/admin-settings.php`
- `php tests/smoke.php`
- `npm run build`
