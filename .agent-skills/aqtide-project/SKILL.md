---
name: aqtide-project
description: AqTide 项目专用开发、调试、评审和双包发布 Skill。处理 PHP Core、Module、Theme、Plugin、Installer、Vue Admin、Settings、Permission、Public API、Bug 修复、版本升级或打包时使用。
---

# AqTide Project Skill

> **文件说明：这是 AqTide Agent 的执行手册。**规则真源在 `/AGENTS.md` 与 `/docs/rules/`，本 Skill 负责确保每次开发真的按规则执行，而不是只“知道规则”。

## A. 每次任务第一步

按顺序读取：

1. `/AGENTS.md`
2. 紧接着读取 `/.agent-skills/` 下全部 `SKILL.md`，包括当前看似与任务无关的本地 Skill；目录新增 Skill 后自动纳入此步骤。
3. `/docs/rules/principles.md`
4. `/docs/rules/development.md`
5. `/bug.md`
6. 与任务相关的 `/docs/rules/code.md`、`review.md`、`version.md`、`package.md`
7. 相关源码、调用方、测试

**禁止**根据以前聊天中的路径/架构直接修改；仓库当前源码才是事实来源。

## B. 写代码前四大原则检查

任何非平凡代码先回答：

### 1. DRY / 避免重复
- 项目里已有同职责实现吗？
- 能增强现有能力就不再做第二套。
- 不为了表面相似强行抽象不同变化原因的逻辑。

### 2. SRP / 单一职责
- 这个文件主要职责能一句话说清吗？
- 是否把不相关功能塞在一起？
- 是否反过来拆得太细，一个完整功能散成五六个微文件？

### 3. 高内聚、低耦合
- 同一能力是否放在一起？
- 调用方是否只依赖稳定接口，而不是内部文件布局？
- 修改一个模块是否会无故牵连其他模块？

### 4. OCP / 开闭原则
- 新能力能否通过 Module / Plugin / Theme / Settings / Capability / Event / Hook 扩展？
- 已验收稳定代码能否保持最小修改？
- 如果是 Bug / 安全根因，必须修源头，不能为了 OCP 拒绝正确修改。

## C. 修改边界

动代码前在心里或工作记录中明确：

- **允许改动项**：用户本次点名的功能、关联测试、必要规则/日志。
- **冻结项**：没有要求变化的 UI、交互、API 契约、数据流、性能基线、Installer 已验收流程。

如果实现必须越过冻结项，先说明原因，不自行扩大需求。

## D. 文件和目录怎么放

### 目录
- 根/功能目录保留少量入口文件，例如 `Module.php`、`routes.php`、主 Service。
- 其余按真实子能力放一层清楚子目录。
- 不允许所有文件无限平铺；也不允许五六层空目录。
- 每个文件夹只管自己的能力，业务和基础设施不混放。

### 文件粒度
- 一个文件能清楚完成一个完整功能，就保持一个文件。
- 只有出现独立业务意义/生命周期/安全边界/可替换实现时才拆。
- 短语义名优先，如 `LicenseGrant.php` / `LicenseRevoke.php`。
- 同一连续实现可用 `License.php` / `LicenseOne.php` / `LicenseTwo.php`。
- One/Two 不能跨职责；超过少量连续文件时重新评审边界。

### 公共静态资源
- `/public/static/` 顶层只允许 `admin/`、`css/`、`fonts/`、`image/`、`js/`、`vendor/` 这些职责目录，不得平铺文件。
- CSS 只放 `css/`、浏览器 JS 只放 `js/`、图片只放 `image/`；**完整字体包是例外**，`fonts/{包名}/` 可以同时保存该包的字体二进制、官方/适配 CSS 与说明。
- 同类资源按真实来源/能力分一层稳定子目录，禁止无限平铺；字体公共入口固定为 `css/fonts/fonts.css`，它只引用各 `fonts/{包名}/` 的字体包 CSS，不拆分字体包。
- 公共样式跨目录引用使用 `/static/...` Web Root 绝对路径，避免用多层 `../../..` 绑定目录层级；字体包内部的同目录文件可使用简短相对路径。
- 字体包目录名不带下载项目编号或版本号。升级直接覆盖稳定目录内的字体文件和对应 CSS，调用页面始终引用 `css/fonts/fonts.css`，不改业务代码。
- 本机安装字体不能成为线上依赖；部署需要的字体必须在项目 `public/static/fonts/` 内。

## E. 注释硬规则

### 文件头
关键 PHP / JS / CSS / Vue / Markdown 文件必须先告诉维护者：

- 这是什么文件；
- 主要职责；
- 直接关联文件；
- 必要时补安全边界/调用方。

### 流程注释
复杂逻辑使用**完全同名**的成对标记：

```php
// ==================== 开始：权限写入 ====================
...
// ==================== 结束：权限写入 ====================
```

```css
/* ==================== 开始：Installer 欢迎页 ==================== */
...
/* ==================== 结束：Installer 欢迎页 ==================== */
```

缺一边、标题不一致都视为不合格。简单代码不滥用大段注释。

## F. AqTide 架构固定边界

- 不迁移 Laravel / Hyperf。
- Core 只基础设施；Forum / Blog / AI 属于 Module。
- 前台 PHP SSR Theme + AqTpl；Theme 不做业务/数据库。
- Vue 只做后台，源码 `/admin/`，构建 `/public/static/admin/`。
- APP 只依赖 Public API，不建立 App Theme。
- Settings / Permission / Security / i18n 等只能一套主实现。
- 自定义后台入口最终属于 Settings Platform 安全设置。

### 功能归属强制判断

新增功能先写归属，不允许按“当前页面在哪里”把业务全部塞进同一目录：

- `source/core/`：跨业务、无具体业务名词的平台能力，如 Database、Cache、Session、Security、i18n、Template、Settings、Permission、Queue、Extension。
- `source/app/`：`site/admin/api/console` 的路由注册、Context 组装、入口编排和响应适配；不复制 Module 业务规则。
- `modules/{id}/`：具体业务实体、Schema、Service、流程、事件、业务 API 和测试，如 User、Forum、Blog、AI、Media、Search、Notification。
- `extensions/themes/{id}/`：AqTpl 模板、布局、头尾、导航、CSS、JS、图片、字体、主题 i18n 和 presets；不得查询数据库、调用业务 Service、读取敏感配置或替代服务端权限。
- `/admin/`：Vue 后台界面；最终校验、权限、审计和业务逻辑必须在 PHP Admin API/Module/Core。
- `extensions/plugins/{id}/`：通过 Public API、Event、Hook、Contract 接入的可选第三方能力，不覆盖 Core/Module/Theme 主实现。
- Settings Platform：站长可编辑值的声明、校验和数据库存储；Admin 编辑，App 提供 Context，Theme 展示。

快速口诀：**业务进 Module，平台进 Core，入口进 App，表现进 Theme，后台画面进 Admin，可选能力进 Plugin，可编辑值进 Settings。**

主题独立性硬规则：认证/用户、Blog、Forum、AI 等 AqTide 核心业务能力必须留在官方 Module（分别优先检查 `modules/user/`、`modules/blog/`、`modules/forum/`、`modules/ai/`），通用基础设施留在 Core；Theme 只能呈现这些能力。更换 Theme 后，登录注册、博客、论坛和 AI 仍必须可用；第三方增强只能通过 Public API、Event、Hook、Contract 进入 Plugin，禁止把业务能力藏进主题。

错放检查：Theme 不查库，Core 不认识 Forum/Blog/AI，Vue 不做最终权限，Module/Plugin 不复制 Core 基础设施，前台主题 CSS 不进入 Admin 或 `public/static/css/`。遇到跨层功能，必须在任务开始写明各层职责和单向依赖。

## G. Bug 修复流程

### P0：首帧稳定与认证门

- 登录、安全验证、权限门和会话恢复必须先渲染稳定的中性壳层，禁止受保护页面与安全验证页互相闪现。
- 固定首帧尺寸，异步状态使用占位、`visibility` 或 `opacity` 切换，不能用反复移除/插入布局的方式制造跳动。
- 新增后台入口或路由守卫时，必须验证普通刷新、强制刷新、同标签恢复、凭证过期、新标签页和网络短暂失败。

## F.1 主题、模板与 CSS 系统规则

- 默认主题描述文件使用 `default_*.json`；`default` 固定不变，`*` 由主题开发者自定义，标准示例为 `default_aqtide.json`，不得使用通用 `manifest.json`。这里只约束主题描述文件；AEC 扩展包根目录的 `manifest.json` 属于独立安装包格式。
- 系统提供 AqTpl 语法、导航、循环、分页、权限判断、模板层级和公共模板入口；默认主题的具体页面模板不复制到 `source/app/site/templates/`。
- 主题使用“模板语法 + HTML + CSS + JavaScript”开发，方向参考 Discuz 的模板与组件组织，但只使用 AqTide 自己的白名单 AqTpl；不得在主题模板中写原生 PHP、`eval`、数据库查询、Service/Container 调用或最终权限判断。
- 主题可复用表现组件统一放在 `units/`，使用 `{unit common/xxx}` 调用 `units/common/xxx.php`。Unit 在编译期展开、继承安全 Context、支持有限嵌套，并由 Core 检查路径和循环；不要在每个主题另起一套 cell/cells 引擎。
- `{view}` 适合独立 View，`{template}` 适合可读的公共模板引用，`{embedview}` 适合编译期内嵌，`{unit}` 适合主题组件；同时兼容 `<!--{if ...}-->`、`<!--{loop ...}-->`、`{lang ...}` 和 `{hook/name}` 等可读写法。普通 HTML、class、静态文案和 CSS/JS 直接写，动态属性使用自动转义的 Context 变量。循环统一使用 `loop`，`each` 只作旧模板兼容别名。新增 AqTpl 指令必须有真实、重复、可测试的表现需求；优先新增 Unit，不为兼容 Discuz 历史边角语法而复杂化。
- 默认主题直接维护 `extensions/themes/default/` 根目录模板；其他主题也直接在 `extensions/themes/{id}/` 根目录覆盖需要变化的同名模板，禁止额外创建 `templates/` 包装层。模板查找顺序为当前主题 -> 父主题 -> 默认主题，并且必须检查循环和路径越界。
- 主题根目录按 `common/`、`site/`、`forum/`、`blog/`、`ai/`、`user/`、`error/`、`layouts/`、`units/`、`presets/`、`i18n/` 和 `static/` 分类；`static/` 内固定使用 `images/`、`fonts/`、`css/`、`js/`，CSS/JS 再按 `common/`、`site/`、`forum/`、`blog/`、`ai/`、`editor/` 等能力域分类，禁止无限平铺。
- 主题 CSS 源文件不进入 `public/static/css/`；`public/static/css/` 只保留与主题无关的系统级 CSS 能力。主题 CSS、JS、图片和字体分别维护在主题 `static/{css,js,images,fonts}/`，主题 CSS 编译缓存统一进入 `storage/cache/theme/css/`，不得使用 `data/cache/`。
- `storage/cache/template/` 继续保存 AqTpl 编译缓存；所有主题、模板和数据缓存均可重建，不得混入站点永久数据或 Secret。
- 主题公共变量统一放在主题 `static/css/common/`，业务 CSS 只消费稳定语义变量；后台可编辑变量必须走 Settings Service / 数据库，保存后使主题 CSS 缓存失效并重新编译。
- Vue Admin 与前台主题隔离：Admin 使用 `/admin/` 并构建到 `/public/static/admin/`，不得把后台 CSS 放进主题，也不得让前台主题 CSS 污染 Admin。
- 主题迁移必须是替换而不是并行兼容：验证通过后移除旧 `manifest.json` 读取、旧 `views/` / `fragments/` 入口、旧主题 CSS 入口、`source/app/site/templates/` 默认页面副本和旧兼容 fallback；旧方案只能留在历史记录，后续新功能只能引用新结构。

1. 先搜索 `/bug.md` 的现象、关键字、错误码、涉及文件。
2. 如果有历史条目，先验证根因是否相同，不机械复制旧补丁。
3. 定位真实根因，禁止通过删功能、关闭动画、吞异常、放宽权限来“让问题消失”。
4. 修复后新增/更新回归测试。
5. 把本次 Bug 按模板追加到 `/bug.md`，并使用稳定的“问题家族前缀-序号”编号，例如 `WELCOME-FLICKER-1`。

编号规则：标题必须使用“英文稳定编号 + 中文问题说明 + 版本号”，例如 `WELCOME-FLICKER-1（安装器欢迎页/主内容区/闪屏/抖动类）— 首帧内容闪动（0.1.54）`；中文说明写明页面、位置和现象类别。同一类现象或根因继续沿用英文前缀递增，不同问题重新建立新前缀；编号不得复用。

Bug 条目必须能让下一位维护者快速知道：**哪里坏、为什么坏、改哪里、怎么验证。**

## H. 文档规则

`docs/` 根只留 `README.md` 索引：

```text
rules/      当前规则
arch/       架构/数据/性能
guide/      部署/使用
installer/  安装器专项
history/    audit/UI review/dev log
```

新增 Markdown：
- 文件名短、职责直接；
- 第一行写 `<!-- 文件说明：... -->`；
- 历史文档放 history，不拿历史结论覆盖当前规则。

## I. 版本和日志流程

版本：

```text
0.1.0 ... 0.1.100 -> 0.2.0
0.2.0 ... 0.2.100 -> 0.3.0
```

每版本同步：

- `/updata-log.md`：用户可读，dev/release 都有。
- `/updata-log-dev.md`：开发细节，仅 dev。
- `/bug.md`：真实 Bug 修复知识库，仅 dev。
- `/docs/history/dev-log.md`：长期开发历史。

版本 fallback / README / LICENSE / Vue package 等按 `/docs/rules/version.md` 检查。

## J. 双包发布

**每个版本都必须产出：**

```text
AqTide-{version}-dev.zip
AqTide-{version}-release.zip
```

正式包必须从同一源码白名单生成，不允许手工维护第二份 release 源码。

release 禁止带：

- AGENTS.md / .agent-skills
- docs / tests / tools
- admin Vue 源码 / node_modules
- updata-log-dev.md / bug.md
- composer.json / Git 元数据 / 开发缓存

release 必须保留 `/updata-log.md`。

## K. 性能检查

- 新逻辑是否每请求扫描目录？
- 是否重复查设置/数据库？
- 是否能 Lazy Load？
- 是否破坏 ClassMap / OPcache / manifest / 编译缓存？
- 是否为了抽象增加大量无价值对象创建？

性能优化不能绕过安全校验。

## L. 安全检查

- 外部输入是否校验/限制？
- SQL 是否预处理？
- HTML 是否默认转义？
- Secret 是否可能进入日志/前端/缓存？
- Admin 是否服务端逐请求 Permission？
- CSRF / Session / Rate Limit 是否复用统一能力？
- Package / Upload 是否做路径、MIME、签名和执行边界控制？

## M. 完成前固定清单

1. 检查 diff 是否只包含必要变化。
2. 运行任务专项测试。
3. 运行 `php tools/audit.php`。
4. Vue 变化则运行 Admin build/check。
5. 更新 `updata-log.md` + `updata-log-dev.md`。
6. 有 Bug 修复则更新 `bug.md`。
7. 更新版本号和历史 Audit。
8. 从同源构建 release，并运行 release boundary。
9. 生成准确命名的 dev/release ZIP。
10. 最终汇报改了什么、为什么、关键文件、测试结果、剩余技术债。

## N. 用户新增长期准则

用户提出新的长期开发规范时，不允许只回复“记住了”。必须判断落点：

- 总规则 -> `AGENTS.md`
- 详细开发规则 -> `docs/rules/development.md` 或对应 rules 文件
- Agent 流程 -> 本 `SKILL.md`
- 可机器判断 -> 增强现有 `tools/check-*.php`
- 新 Bug 经验 -> `bug.md`
- 新版本变化 -> 两份 update log

完成后再交付源码包。
