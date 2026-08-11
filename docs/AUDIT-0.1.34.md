# AqTide 0.1.34 审核记录

## 本版本审核目标

- 1Panel / Nginx / OpenResty 以 `public/` 为运行目录时，只保留真实需要的 Web Server 规则。
- 根目录 `nginx.htaccess` 不再进入开发约束与正式发布包。
- 已有同前缀数据时，Installer 只对能验证为 AqTide 的站点开放恢复或重装。
- 恢复必须保留数据、禁止降级，并在最终事务重新核对 `installation_id`。
- 重装必须显式确认，未知同前缀表禁止删除。
- 正式安装进度必须来自服务器真实任务，并能展示 Migration 实际创建的数据表。

## 关键文件

- `install/include/database.php`：既有安装识别、恢复、受保护重装。
- `install/include/install.php`：`fresh / recover / reinstall` Installer Session 状态。
- `install/index.php`：探测、模式选择、最终事务复验、任务进度。
- `source/core/database/Migration.php`：真实新增表回调。
- `install/template/page.php`：恢复复核与任务明细容器。
- `install/static/install.js`：紧凑数据库摘要、恢复/重装动作、任务列表。
- `install/static/install.css`：对应紧凑 UI。
- `tools/build-release.php`、`tools/check-release-boundary.php`：正式包删除并禁止 `nginx.htaccess`。

## 自动审核结果

2026-08-11 执行 `php tools/audit.php`：全部通过。

覆盖源码规范、架构边界、i18n、AqTpl、Installer Smoke、许可、真实阶段轨道、正式安装实时进度、响应式布局、统一舞台、环境检测、密码体验、安全性能、分步工作流、自删除边界、HTTP / OpenResty 路由、重复安装硬锁、多数据库可移植性、数据平台、AEC、UI、后台认证、Smoke 与模板安全。

## 安全结论

- `public/` 仍是唯一推荐 Web Root。
- 未识别为 AqTide 的同前缀数据不会提供删除按钮，服务器端也会再次拒绝。
- 已识别的站点恢复时，数据库版本高于当前程序版本会拒绝降级。
- 用户确认后若目标数据库 `installation_id` 发生变化，最终事务停止。
- 本地 `aq-config.php` 已丢失的恢复场景会生成新的安全密钥；数据库数据保留，但未来任何依赖旧本地密钥加密的数据都不能凭数据库反推出旧密钥，因此生产站点应正常备份配置文件。
