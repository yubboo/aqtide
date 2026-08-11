# AqTide 0.1.1 代码审核结果

## 本版本目标

把 0.1.0 的最小 Installer 升级为可正式测试的首次安装程序，并且不破坏既定 Core / Module / Theme / Static / i18n 边界。

## 自动检查

- PHP 源码语法与 AqTpl 原生 PHP 禁止规则：通过。
- 中文“开始 / 结束”流程注释配对：通过。
- zh-CN / zh-TW / en-US i18n 文件结构与 Key：通过。
- AqTpl 默认主题全量编译：通过。
- AqTpl 安全输出测试：通过。
- AqTide Application Smoke Test：通过。
- Installer 非数据库 Smoke Test：通过。
- Installer UI 设计工程静态规则：通过。
- PHP 内置 Web Server 下 `/install`、Installer CSS 代理、许可 POST、环境检测页面：通过。
- 无效数据库连接探测返回安全 JSON 错误，不泄露 PDO 原始异常：通过。

## 数据库 E2E 边界

0.1.0 已由项目方在小皮面板真实完成 MySQL 安装并进入首页。0.1.1 修改了 Installer 数据库流程，因此在项目方下一轮小皮面板测试前，不把“0.1.1 真实 MySQL 全流程”伪报为通过。

## 正式包边界

正式包必须由 `tools/build-release.php` 白名单生成，并再次运行 `tools/check-release-boundary.php`。`.agent-skills/`、`docs/`、`tests/`、`tools/`、`composer.json` 等开发内容不得进入正式包。
