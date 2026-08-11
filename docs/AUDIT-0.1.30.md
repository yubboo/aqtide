# AqTide 0.1.30 审核记录

0.1.30 正式进入管理后台开发阶段。本版只实现后台认证、统一后台外壳与真实 Dashboard，不创建没有真实能力的后台菜单页。

## 架构边界

- Admin 代码集中在 `source/app/admin/`，当前只有 `Admin.php`、`AdminAuth.php`、`Dashboard.php` 三个真实职责文件。
- 管理员身份查询与密码校验统一通过 `modules/user/src/UserService.php`，Admin 不直接访问 `users` 表。
- Session、CSRF、Cache、RateLimiter 继续属于 Core 公共能力，没有在 Admin 复制第二套实现。
- 后台视图继续使用 AqTpl；官方 CSS / JS 只使用 `public/static/css/admin.css` 与 `public/static/js/admin.js`。
- 没有为后台新增 `assets/`、`static/`、`controllers/`、`services/` 等无必要目录。

## 安全审核

- 登录成功后轮换 Session ID 与 CSRF Token。
- 登录失败统一返回，不通过错误文本暴露“账号不存在 / 密码错误”的差异。
- 不存在账号仍执行固定密码哈希校验，降低明显的账号枚举时序差异。
- 登录限流使用统一 Cache 原子计数，可跨 PHP-FPM Worker 共享。
- 管理员 Session 同时具有空闲超时与绝对超时；受保护请求会重新核对管理员角色与账号状态。
- Logout 只接受 POST + CSRF，不通过 GET 触发状态修改。
- 后台默认发送 `no-store`、`X-Frame-Options: DENY`、`nosniff`、`Referrer-Policy: same-origin` 与严格 self CSP。
- `Request::ip()` 默认只信任 Web Server 提供的 `REMOTE_ADDR`，不直接信任任意 `X-Forwarded-For`。

## 基础能力修正

- Cache 契约新增原子 `increment()`。
- FileCache 使用 `flock` 保证计数更新的跨进程互斥；RedisCache 使用 Redis 原子能力。
- RateLimiter 不再依赖单 PHP 进程内存状态。
- AqTide Module 自动加载器补充 `modules/{module}/src/` 解析。
- AqTpl Compiler 修复条件表达式中合法 View Context 变量被误判为裸标识符的问题。

## 自动审核

统一执行：

```bash
php tools/audit.php
```

其中 0.1.30 新增/强化：

- 架构与目录边界审核。
- 后台认证与 Dashboard 回归测试。
- Admin CSS / JS UI 工程检查。
- AqTpl 编译与安全测试继续覆盖新的后台 Layout / View。

`tests/admin-auth.php` 使用内存 Fake PDO 验证应用层登录/退出流程，因此它只能证明 AqTide 应用层行为，不等同于真实 MySQL / PostgreSQL 端到端测试。正式服务器仍需执行一次真实 `/admin` 登录验收。
