# AqTide 0.1.45 审核记录

本版本仅调整 Installer 语言包装载与变量暴露方式。

- `lang_install.php` 显式定义 `$clang`；`lang_check.php` 显式定义 `$checklang`；`lang_database.php` 显式定义 `$dblang`。
- `install/index.php` Locale 白名单校验后直接 `require` 三个语言文件。
- 模板和 Installer 后端直接数组索引，移除 `aq_install_language()` / `aq_install_text()` 二次加载层。
- 三语言文件继续 `return` 同一变量数组，兼容 Core i18n 和 `tools/check-i18n.php`。
- 0.1.44 顶部进度与刷新稳定实现作为冻结基线，本版本未改动其行为逻辑。

最终结果以 `php tools/audit.php` 与正式包边界检查为准。
