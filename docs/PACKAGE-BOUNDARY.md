# AqTide 开发包 / 正式包边界

AqTide 永远只维护一份开发源码，正式包通过 `tools/build-release.php` 白名单生成。

## 正式包允许

- 运行核心：`app.php`、`autoload.php`、`source/`、`modules/`、`config/`
- 安装与站点：`install/`、`public/`、`extensions/`、`storage/`
- CLI / 运行依赖：`bin/`、`vendor/`
- 用户文档：`README.md`、`LICENSE`、`updata-log.md`
- 配置模板：`aq-config-sample.php`

## 正式包禁止

- `docs/`
- `tests/`
- `tools/`
- `composer.json`
- `.gitignore`
- `docs/developer-version-log.md`
- 测试缓存、开发构建信息、Git 元数据

正式包构建后必须运行 `tools/check-release-boundary.php`。
