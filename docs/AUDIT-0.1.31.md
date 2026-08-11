# AqTide 0.1.31 审核记录

## 本版范围

0.1.31 是 Installer 体验修订版，不扩大 Core / Module 边界，也不提前开发 0.1.32 的用户角色权限体系。

### 管理员账号

- 用户名服务端长度：1-64 个 Unicode 字符。
- 支持单个中文字符。
- 拒绝 ASCII 控制字符，以及 `%`、`,`、`*`、`"`、`<`、`>`、`&`、`'` 等高风险分隔符。
- 密码仍保持 8-128 个字符硬边界。
- 保存站点步骤要求 `admin_password_confirm` 与管理员密码完全一致。
- 确认密码不进入复核页面，不作为实例配置持久化。

### 密码强度 UI

- 空密码时强度组件不可见。
- 使用固定高度 Slot 预留空间，显现时不改变后续字段位置。
- 四档视觉：红 → 橙红 → 浅蓝 → 粉蓝。
- 二次密码实时显示一致 / 不一致状态，但服务器仍独立校验。

### 正式安装进度

- 服务器真实任务节点仍是唯一进度真相来源。
- 浏览器显示值只能在“当前已显示值 → 最新服务器真实目标”之间补间，不允许超过目标。
- `requestAnimationFrame` 只在存在待补间差值时运行；到达真实目标后停止。
- 前段速度较慢、后段逐步加快，改善 1%-100% 的视觉连续性。
- 服务器未确认完成时绝不进入 100% 完成页。
- `prefers-reduced-motion` 下直接应用真实节点，不强制动画。

## 关联文件

- `/install/template/page.php`
- `/install/include/database.php`
- `/install/index.php`
- `/install/static/install.js`
- `/install/static/install.css`
- `/source/i18n/*/install/lang_database.php`
- `/tests/installer-ux-polish.php`
- `/tests/installer-transaction-progress.php`
- `/tests/installer-workflow.php`
- `/tools/check-ui.php`

## 测试边界

本地 Audit 覆盖静态结构、PHP 语法、i18n 一致性、Installer 工作流、真实进度协议、OpenResty 无扩展名路由、安全边界与 UI 工程规则。真实 MySQL / PostgreSQL / Redis E2E 仍以实际服务器验证为准。
