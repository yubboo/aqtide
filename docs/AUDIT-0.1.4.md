# AqTide 0.1.4 代码审核结果

## 本轮目标

- 删除 Installer 顶部重复的 5 步步骤导航，只保留单一安装进度反馈。
- 修复 0.1.3 动画 easing 变量缺失导致的进度动效失效。
- 把固定小点升级为近景 / 中景 / 远景三层持续流动粒子。
- 不修改 Installer 数据库、许可、CSRF、配置写入和安装状态机业务。

## 自动审核

`php tools/audit.php` 全部通过：源码规范、59 个 i18n 文件、25 个 AqTpl View、Installer Smoke、UI 设计工程、Application Smoke、AqTpl 安全测试。

## 正式包验证

- Application 版本：`0.1.4`。
- `/install?step=2&locale=zh-CN` 正常渲染。
- `.steps--horizontal` 数量为 0。
- 三层动态粒子结构存在。
- Installer CSS 包含 `--aq-ease-in-out` 和 `aq-particle-stream-near`。
- 正式包边界检查通过。

## 0.1.3 动画问题根因

0.1.3 的扫光、手柄呼吸和旧粒子动画引用 `var(--aq-ease-in-out)`，但根设计变量没有定义它，导致相关 `animation` shorthand 无法生效。本版本补齐变量，并将主体粒子流改为三层 `linear + transform` 持续运动。

## 结论

0.1.4 可以进入小皮面板进行真实浏览器视觉确认。本轮未修改数据库初始化业务。
