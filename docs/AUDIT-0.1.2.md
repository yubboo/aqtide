# AqTide 0.1.2 代码审核结果

## 本版本目标

把 Installer 的欢迎、许可协议与环境检测三段体验重新梳理：欢迎页只承担开始动作；许可协议独立成一步并具备阅读门槛；环境检测改成画廊卡片，同时不破坏 0.1.1 已完成的数据库、安全与正式包边界。

## 自动检查

- PHP 源码语法与 AqTpl 原生 PHP 禁止规则：通过。
- 中文“开始 / 结束”流程注释配对：通过。
- zh-CN / zh-TW / en-US i18n 文件结构与 Key：通过，共 59 个语言文件。
- AqTpl 默认主题全量编译：通过，共 25 个 View。
- AqTpl 安全输出测试：通过。
- AqTide Application Smoke Test：通过。
- Installer 非数据库 Smoke Test：通过。
- Installer UI 设计工程静态规则：通过。

## Installer HTTP 流程验证

使用 PHP 内置 Web Server 对 0.1.2 开发树执行非数据库 HTTP 验证：

- `/install?step=1`：欢迎页返回 200，并包含醒目的“开始安装”。
- `/install?step=2`：独立许可协议页返回 200。
- `mark_license_read`：滚动完成标记接口返回 `{"ok":true,"ready":true}`。
- 完成阅读后提交 `accept_license`：返回 302，并允许进入环境检测。
- 未滚动且未等待 10 秒直接提交许可：服务器拒绝继续。
- 同一 Session 停留满 10 秒后提交许可：服务器返回 302，倒计时门槛生效。
- `/install?step=3`：环境检测页返回 200，页面包含 `check-gallery` 与 `check-card` 结构。

## UI 审核

- 欢迎页不再显示功能说明卡片、系统条带和内嵌协议，避免首屏信息过载。
- 许可协议采用独立滚动阅读区；最终接受仍需要用户点击明确确认按钮，不采用无交互自动提交。
- 环境检测采用双列画廊卡片；默认只展开“运行环境”，其余分类保持可点击展开。
- 底部操作区继续固定，不随内容滚动改变位置。
- 禁止 `transition: all`、普通 UI `ease-in` 和 `scale(0)`；保留 `prefers-reduced-motion` 与精确指针 Hover 边界。

## 数据库 E2E 边界

0.1.1 已由项目方在小皮面板完成真实安装并看到新版 Installer UI。0.1.2 本轮主要修改欢迎、许可与环境检测流程，没有宣称新的 MySQL 全流程实测已完成；正式交付后仍应由项目方使用小皮面板从空数据库完整安装一次。

## 正式包边界

正式包必须继续由 `tools/build-release.php` 白名单生成，并通过 `tools/check-release-boundary.php`。`.agent-skills/`、`docs/`、`tests/`、`tools/`、`composer.json` 等开发内容不得进入正式包。
