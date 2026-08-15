<!-- 文件说明：AqTide 0.1.x 架构说明。 -->
# AqTide 0.1.x 架构说明

AqTide 是 CMS + BBS + AI 一体化平台。0.1.x 固定以下主边界：

```text
app.php
  ↓
Application
  ├─ Core
  ├─ App
  ├─ Modules
  ├─ Extensions
  └─ Theme / AqTpl
```

## 依赖方向

```text
App ─────► Core
App ─────► Modules
Modules ─► Core
Plugins ─► Public API / Event / Hook
Themes ──► AqTpl Theme API
```

禁止 `Core -> Forum/Blog/AI`。

## 功能归属速查

新增功能按职责拆分，不按页面位置整块堆放：

| 层 | 负责 | 不负责 |
| --- | --- | --- |
| Core | 跨业务基础设施：数据库、缓存、Session、安全、i18n、模板、设置、权限、队列 | Forum、Blog、AI 等具体业务 |
| App | site/admin/api/console 入口注册、Context 组装、响应编排 | 业务实体和复杂业务规则 |
| Module | User、Forum、Blog、AI、Media 等业务数据、流程和规则 | 重复实现 Core 平台能力 |
| Theme | AqTpl 页面模板、布局、CSS、JS、图片、字体和主题语言 | 数据库、Service、Container、敏感配置和最终权限判断 |
| Admin | Vue 后台页面和交互 | 服务端安全边界和最终业务校验 |
| Plugin | 可选第三方能力，通过 API/Event/Hook/Contract 扩展 | 覆盖 Core 或复制平台主实现 |

判断口诀：业务进 Module，平台进 Core，入口进 App，表现进 Theme，后台画面进 Admin，可选外部能力进 Plugin，可编辑值进 Settings。

推荐调用链：

```text
请求 -> App 入口 -> Module 业务 -> Core 平台能力 -> 数据库
                              └-> Event/API
页面 <- Theme/AqTpl <- App 安全 Context
后台 Vue -> Admin API -> Permission + Module/Core
```

详细硬规则见 `docs/rules/development.md` 第 5.1 节。


## 目录自治与代码聚合边界

AqTide 的模块化以“能力边界清楚”为目标，不以“文件数量多”为目标。完整硬规则见 `docs/rules/development.md`。

```text
Core      = 平台能力，不认识具体业务
App       = site/admin/api/console 运行入口与界面编排
Modules   = 官方业务能力
Extensions= 第三方扩展包
Public    = 唯一正常运行时静态资源根
Storage   = 运行与持久数据
Install   = 可物理删除的独立首次安装器
```

同一功能应尽量聚合在同一能力目录；少量文件允许平铺，职责真实增长后再增加一层子目录。一个文件可以清楚完成时禁止机械拆成 Controller/Service/DTO/Validator 等碎片。确需拆分时优先同前缀相邻命名，必要时允许 `One / Two / Three` 连续伴随文件。

正常官方静态资源只进入 `public/static/{css,js,image,font,vendor}`；`install/static/` 是唯一产品级例外。`source/app/`、`source/core/` 与官方 `modules/` 禁止私建第二套 static/assets/css/js。

## 配置

`config/*.php` 是产品默认值；`aq-config.php` 是当前站点实例值；数据库动态设置只保存允许后台修改的业务配置。敏感启动配置不得由数据库覆盖。

## 数据库

Core 迁移引擎位于 `source/core/database/`。系统级迁移位于其 `migrations/`；Module 只用根层 `schema.php` 声明自己的结构。

## AqTpl

AqTpl 源 View 使用 `.php` 后缀但不执行原生 PHP。`{view}` 独立编译/缓存；`{embedview}` 编译时展开并进入父 View 依赖图；`{unit common/xxx}` 编译期展开主题 `units/common/xxx.php` 组件。组件与 View 都继承安全 Context，路径、循环和输出由 Core 编译器统一校验。编译产物写入 `storage/cache/template/`。

## 主题

主题描述文件遵守 `default_*.json`：`default` 固定不变，`*` 由主题开发者自定义，标准示例为 `default_aqtide.json`；不得使用此前错误的 `{theme-id}_aqtide.json` 规则。系统提供 AqTpl 基础逻辑、导航、循环、权限判断和模板层级，默认主题具体页面模板直接位于 `extensions/themes/default/` 根目录，其他主题也在 `extensions/themes/{theme-id}/` 根目录覆盖同名模板；查找顺序为当前主题、父主题、默认主题，不再套 `templates/` 包装层。主题 CSS、JS、图片和字体源文件分别位于主题自己的 `static/css`、`static/js`、`static/images`、`static/fonts` 能力目录，编译缓存位于 `storage/cache/theme/css/`，不进入 `public/static/css/` 或 `data/cache/`。这里的命名规则仅针对主题描述文件，AEC 扩展包根目录的 `manifest.json` 属于独立的安装包格式，不与主题描述文件混用。


## i18n 归属

`source/i18n/` 是 AqTide 核心随包发布的官方语言域；Installer 作为核心安装器使用 `source/i18n/{locale}/install/`。

第三方扩展语言数据跟随扩展自身：

```text
extensions/plugins/{plugin-id}/i18n/{locale}/...
extensions/themes/{theme-id}/i18n/{locale}/...
```

Core I18n 负责统一加载、缓存、fallback 与 `plugin:{id}` / `theme:{id}` 来源隔离。插件/主题不得把语言文件写入 `source/i18n/`，卸载扩展后语言资源必须随扩展目录一并消失。

## 持久数据

必须备份：数据库、`aq-config.php`、`storage/uploads/`、`storage/private/`、第三方 `extensions/`。`storage/cache/` 等运行缓存可以重建。

## 数据平台边界（0.1.12）

```text
Core Database  → 数据库适配 / Migration / Transfer
Core Identity  → 外部应用 / 外部身份映射
Core Data      → Connector / Subscription / Outbox
Module         → 只发布业务 Topic，不直接调用第三方数据库
Connector      → Discuz/UCenter / WordPress / 外部系统适配
```

Core 不认识第三方历史表名；具体迁移逻辑必须通过 Connector 转成 AqTide 标准模型后再进入 Service。
