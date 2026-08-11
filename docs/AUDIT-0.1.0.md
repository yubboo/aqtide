# AqTide 0.1.0 首版代码审核结果

审核日期：2026-08-10

## 自动审核结果

- PHP 源码语法检查：通过。
- PHP/CSS/JS “开始/结束”成对注释检查：通过。
- i18n 三语言文件结构与 Key 一致性：通过，共 59 个语言文件/Locale。
- AqTpl 全主题编译检查：通过，共 25 个 View / Fragment / Unit。
- Application Smoke Test：通过。
- AqTpl XSS 默认转义与 SafeHtml 测试：通过。
- 正式包开发内容边界检查：通过。
- 正式包独立启动与首页渲染 Smoke Test：通过。

## 本版本重点人工审核

- Core 未依赖 Forum / Blog / AI 具体业务。
- `aq-config.php` 不进入发行包；Installer 已有文件时拒绝覆盖。
- Installer 数据库测试使用真实 PDO 连接和 `SELECT 1`。
- AqTpl 源 View 禁止原生 PHP 标签，View 路径拒绝 `..` 与动态文件路径。
- `public/` 为推荐 Web Root；Installer 静态文件由 `public/index.php` 做受限代理。
- 正式包由白名单构建，不包含 `docs/`、`tests/`、`tools/`、`composer.json`、`.gitignore`。
- `storage/cache/` 在发布前清空，编译缓存只在运行后生成。

## 已知 0.1.0 边界

0.1.0 是第一版可运行核心骨架，不等同于 Forum / Blog / AI 全功能商业完成版。Queue Worker、完整权限系统、AqDIY 可视化编辑器、在线升级下载/回滚、完整论坛业务等将在后续 0.1.x 版本逐步实现，但必须继续遵守已冻结的目录和依赖边界。
