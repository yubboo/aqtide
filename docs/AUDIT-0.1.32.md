# AqTide 0.1.32 审核记录

## 本版范围

0.1.32 只收口 Installer 管理员密码区的移动端视觉与重复实现，不扩大 Core / Module 边界，也不提前开发后续用户角色权限体系。

### 密码显隐唯一实现

- 数据库、Redis、管理员密码与重复密码继续使用标准 `type="password"`。
- 删除 Installer 自定义“显示/隐藏”按钮与 `data-toggle-password`。
- 删除对应 JavaScript 事件委托、运行时 `showPassword / hidePassword` 数据与 `.input-action` CSS。
- 三套 Installer i18n 删除不再使用的 `show_password / hide_password`。
- 浏览器支持原生密码显隐时只显示浏览器自身控件，避免 Edge/Android 上“小眼睛 + 显示文字”叠加。

### 管理员密码 UI

- 密码强度空值时不可见。
- 强度反馈收紧为一行：密码强度 / 四段轨道 / 当前等级。
- Slot 只预留 18px，避免输入前形成大块空白，同时显现后不推动重复密码字段。
- 四档颜色保持红 → 橙红 → 浅蓝 → 粉蓝。
- 强度详细提示保留为可访问文本，不再占用第二行视觉高度。
- 二次密码实时一致性提示和服务器 `hash_equals()` 独立复核保持不变。

### 代码去重

- 密码显隐能力只保留浏览器原生实现，不维护第二套前端逻辑。
- 密码强度颜色只保留一组 CSS 定义，删除 0.1.31 后置同名覆盖。
- `tests/installer-ux-polish.php` 明确禁止 `data-toggle-password`、`input-action`、`showPassword`、`hidePassword` 再次出现。

## 关联文件

- `/install/template/page.php`
- `/install/static/install.js`
- `/install/static/install.css`
- `/source/i18n/*/install/lang_database.php`
- `/tests/installer-ux-polish.php`

## 测试边界

本地 Audit 覆盖源码规范、目录边界、i18n 一致性、Installer 工作流、密码表单 UI、真实进度、安全边界与 PHP 语法。真实移动端浏览器的原生 password 控件外观由浏览器决定，因此 Edge/Android 的最终视觉仍需在实际设备上确认。
