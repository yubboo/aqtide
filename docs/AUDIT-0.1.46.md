# AqTide 0.1.46 审核记录

## 本版本范围

- 前台主导航的账户头像、个人中心和安全退出菜单。
- 默认复用 Vue Admin 的 `/aq-admin`、`/aq-admin/settings` 与 `/aq-admin/api/*`；`aq-config.php` 的 `admin.entry` 可改为合法单段入口，不创建平行后台入口。
- `super_administrator` 与 `administrator` 的统一后台授权。

## 安全边界

- 前台仅根据服务端已验证的后台会话展示入口；实际后台 API 每次请求仍通过 `AdminAccess` 授权。
- 退出继续使用既有 CSRF 表单端点；Vue Admin 继续使用既有 CSRF API 端点。
- 不向主题或 Vue 客户端公开 Session 原始数据、密码哈希或额外访问令牌。

## 后台与主题边界

- 唯一 Vue 后台源码位于项目根目录 `admin/`，PHP 后台应用与固定后台壳位于 `source/app/admin/`。
- `extensions/themes/*` 仅负责前台展示；后台不经过活动主题的模板链，切换主题不会影响 `/aq-admin`。
- Vue 构建产物统一位于 `public/static/admin/`，由核心后台壳加载。

## 验证计划

- PHP 语法检查、Smoke 与模板安全检查。
- Vue Admin 骨架生成完成后，执行管理员/超级管理员的 SPA 会话、菜单和设置页回归。
