<!-- 文件说明：AqTide 开发包与正式部署包的文件边界和构建规则。 -->
# AqTide 开发包 / 正式包边界

AqTide 永远只维护一份开发源码。正式包从同一源码通过白名单生成。

## 开发包

命名：`AqTide-{version}-dev.zip`

应包含：

- 完整源码与 Vue Admin 源码 `admin/`
- `docs/`、`tests/`、`tools/`
- `.agent-skills/`、`AGENTS.md`
- `updata-log.md`、`updata-log-dev.md`、`bug.md`
- `composer.json` 等开发信息

## 正式部署包

命名：`AqTide-{version}-release.zip`

允许：

- 运行核心：`app.php`、`autoload.php`、`source/`、`modules/`、`config/`
- Installer / Web：`install/`、`public/`、`extensions/`、`storage/`
- CLI / 运行依赖：`bin/`、`vendor/`
- 用户文件：`README.md`、`LICENSE`、`updata-log.md`
- 配置模板：`aq-config-sample.php`

禁止：

- `AGENTS.md`
- `.agent-skills/`
- `docs/`
- `tests/`
- `tools/`
- `admin/` Vue 源码（正式包只带 `public/static/admin/` 编译结果）
- `updata-log-dev.md`
- `bug.md`
- `composer.json`
- `.gitignore`、Git 元数据、Node 依赖、开发缓存

正式包构建后必须运行 `tools/check-release-boundary.php`。
