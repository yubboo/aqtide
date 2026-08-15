# AqTide 项目开发总守则（AI / Agent / 人工开发必读）

> **文件说明：这是 AqTide 开发包根目录第一入口。开始写任何代码前必须先读。**
> 长期规则不能只留在聊天记录里；新增长期准则必须同步本文件、对应规则文档、项目 Skill，能自动检查的还要接入 Audit。

## 1. 开工前固定顺序

任何 PHP / Vue / Installer / Theme / Module / Plugin / API / 打包任务，先做：

1. 读 `/AGENTS.md`。
2. 紧接着完整读取 `/.agent-skills/` 下**全部** `SKILL.md`（当前包含 `aqtide-project`、`emil-design-eng`；以后新增也必须一起读），不得只挑与当前任务看起来相关的一份。
3. 读 `/docs/rules/principles.md` 的四大编程原则。
4. 读 `/docs/rules/development.md`。
5. 按任务补读 `/docs/rules/code.md`、`review.md`、`version.md`、`package.md`。
6. **先查 `/bug.md`**：同类问题是否已经修过。
7. 搜索现有源码、调用方和测试，禁止凭聊天记忆直接造第二套实现。
8. 写清“允许修改项 / 冻结项”后再动代码。

项目 Skill：`/.agent-skills/aqtide-project/SKILL.md`。

## 2. 写代码必须遵守四大编程原则

详细规则见 `/docs/rules/principles.md`：

1. **避免重复（DRY）**：同职责代码只保留一套主实现。
2. **单一职责（SRP）**：一个模块/类/文件有清楚主要职责，但禁止为了形式过度拆文件。
3. **高内聚、低耦合**：同一能力聚合，不同能力通过稳定边界连接。
4. **开闭原则（OCP）**：稳定核心尽量通过扩展点增加能力；修 Bug 时仍必须修改根因。

AqTide 的“单一职责”**不等于微文件化**。一个完整功能一个文件能清楚维护，就不要机械拆成五六个文件。

## 3. 注释必须有始有终

### 文件开头

关键 PHP / JS / CSS / Vue / Markdown 文件必须先说明“这是什么、负责什么、直接关联谁”。

PHP / JS 示例：

```php
/**
 * AqTide 管理员权限服务。
 *
 * 主要职责：
 * - 读取并判断管理员 Capability。
 *
 * 关联文件：
 * - /source/app/admin/Admin.php
 * - /modules/user/Module.php
 */
```

Markdown 示例：

```text
<!-- 文件说明：AqTide 版本与双包发布规则。 -->
```

### 复杂流程成对注释

必须使用**相同标题**的开始/结束标记：

```php
// ==================== 开始：管理员登录 ====================
...
// ==================== 结束：管理员登录 ====================
```

```css
/* ==================== 开始：后台响应式导航 ==================== */
...
/* ==================== 结束：后台响应式导航 ==================== */
```

开始和结束必须成对；不能只有“开始”没有“结束”，也不能标题不一致。普通一两行代码不要制造注释噪音。

## 4. 版本规则固定

版本按以下方式推进：

```text
0.1.0 -> ... -> 0.1.99 -> 0.1.100 -> 0.2.0
0.2.0 -> ... -> 0.2.100 -> 0.3.0
```

**每一个版本都必须同时有两个包：**

```text
AqTide-{version}-dev.zip
AqTide-{version}-release.zip
```

例如：

```text
AqTide-0.1.54-dev.zip
AqTide-0.1.54-release.zip
```

详细见 `/docs/rules/version.md` 与 `/docs/rules/package.md`。

## 5. 三份更新/修复记录固定存在

### `/updata-log.md`

开发包 + 正式包都有。每个版本记录：

- 新增了什么；
- 优化了什么；
- 修复了哪些 Bug；
- 升级/部署是否有注意事项。

面向站长和使用者，不堆内部实现细节。

### `/updata-log-dev.md`

仅开发包。必须比普通更新日志详细，写清：

- 改了哪些文件；
- 文件路径；
- 为什么改；
- 核心代码/架构怎么改；
- 新增/修改了哪些测试；
- Audit / 构建结果；
- 未解决技术债。

### `/bug.md`

仅开发包。以后遇到 Bug **先查这里再定位**。每条至少包含：

- 版本/日期；
- 现象；
- 根因；
- 修复方式；
- 关键文件；
- 回归测试；
- 同类问题排查提示。

Bug 标题统一使用“英文稳定编号 + 中文问题说明 + 版本号”：例如 `WELCOME-FLICKER-1（安装器欢迎页/主内容区/闪屏/抖动类）— 首帧内容闪动（0.1.54）`。中文说明必须包含页面、具体位置和现象类别；同一类现象或根因沿用英文前缀递增，不同问题建立新的英文前缀；编号不得复用或因版本变化重命名。

## 6. docs 必须分类，不再根目录平铺

`docs/` 根目录只允许索引 `README.md`，其他文档按职责进入：

```text
docs/
├── rules/        当前规则
├── arch/         架构 / 数据 / 性能
├── guide/        部署和使用指南
├── installer/    安装器专项
└── history/      历史 audit / UI review / dev log
```

文件名短、直观。打开 Markdown 第一行必须有“文件说明”。历史 Audit 使用 `history/audit/0.1.54.md`，不再写 `AUDIT-0.1.54.md` 这种长前缀。

## 7. 文件夹骨架必须一眼看懂

- 一个目录只负责一个能力域，不允许业务、基础设施、UI、存储逻辑东放西放。
- 一个目录可以保留少量最重要入口文件在外层，例如 `Module.php`、`routes.php`、主 Service，让维护者一眼找到入口。
- 当内部出现多个**不同子能力**时再建一层子目录分类，不允许所有文件无限平铺。
- 也禁止为了“模块化”创建五六层空目录。
- 删除某一功能时，相关文件应尽量能跟随它的能力目录一起删除，而不是跨项目到处捡残留。

## 8. 文件不要过度拆分，命名要对症

优先：一个职责完整、规模合理的功能放在一个文件。

确实需要拆时：

- 拆分必须代表真实差异，例如授权 / 撤销授权、读取 / 写入、同步 / 异步等。
- 优先短语义名：`LicenseGrant.php`、`LicenseRevoke.php`。
- 如果属于同一连续实现，语义后缀只会变得很长，可使用 `License.php`、`LicenseOne.php`、`LicenseTwo.php`。
- `One/Two/Three` 必须相邻且同属一个功能，不能用来掩盖互不相关的职责。
- 如果已经拆到很多连续文件，停止继续 `Four/Five/Six`，重新评审功能边界。

## 9. 项目骨架与依赖方向

```text
App ─────► Core
App ─────► Modules
Modules ─► Core
Plugins ─► Public Extension / Event / Hook / Contract
Themes ──► AqTpl Theme API
Vue Admin ─► Admin API
APP ─────► Public API
```

- Core 不知道 Forum / Blog / AI。
- Module 不复制 Core 的 Database / Cache / Session / Security / i18n。
- Theme 只负责表现，不查数据库、不访问敏感配置。
- Vue 只做后台界面，服务端 Permission 才是安全边界。
- APP 与网站 Theme 完全独立，不建立 App Theme。
- Settings / Permission / Public API 都是平台能力，业务不得各写一套。

### 10.2 新功能归属判断（长期固定）

以后新增功能先按“能力归属”定位目录，不按文件大小、个人习惯或页面入口决定。功能可以同时涉及多个层，但每一层只放自己的职责：

| 问题 | 归属 | 允许内容 |
| --- | --- | --- |
| 是否是多个业务都能复用的平台能力？ | `source/core/` | Database、Router、Cache、Session、CSRF、Security、i18n、Template、Settings、Permission、Queue、Extension 等稳定基础设施 |
| 是否是具体业务实体、业务流程或业务数据？ | `modules/{id}/` | User、Forum、Blog、AI、Media、Search、Notification 的 Service、Schema、业务路由、事件和业务规则 |
| 是否只是把请求接到平台或业务？ | `source/app/` | `site/admin/api/console` 的入口注册、Context 组装、API 编排和响应适配；不在此处复制业务 Service |
| 是否只改变页面结构、视觉、交互表现或主题资源？ | `extensions/themes/{id}/` | AqTpl 模板、layouts、公共头尾、CSS、JS、图片、字体、主题语言和 presets；不得查库或执行业务逻辑 |
| 是否是后台页面交互？ | `/admin/` + `source/app/admin/` | Vue 页面、状态和请求放 `/admin/`；接口、服务端校验和 Permission 放 PHP，不把安全判断交给 Vue |
| 是否是可选的第三方能力？ | `extensions/plugins/{id}/` | 通过 Public API、Event、Hook、Contract 接入；不得覆盖 Core、Module 或主题核心文件 |

固定判断顺序：

1. 先问“它是不是具体业务？”是则进入 `modules/`，不要先放 Core。
2. 再问“它是否被多个业务共同使用且不包含 Forum/Blog/AI 等业务概念？”只有是才进入 Core。
3. 页面样式、HTML、图片、字体和主题交互进入 Theme；Theme 只消费服务端提供的安全 Context、路由、语言和主题 API。
4. 后台页面进入 Vue Admin；真实数据、业务规则、权限和审计仍在服务端。
5. 站长可编辑值进入 Settings Platform；Theme 只读取设置结果，Module/Plugin 不直接操作设置表。

禁止的错放方式：

- 不在 Theme 中查询数据库、读取 Container、调用 Service 或判断敏感权限。
- 不在 Core 中写 Forum、Blog、AI、帖子、文章、积分等业务规则。
- 不在 Vue 中实现最终权限、价格、角色、发布或安全校验。
- 不在 `source/app/`、`source/core/` 或 Module 私建第二套前台主题静态资源目录。
- 不因“暂时只有一个页面使用”就把业务代码放 Core；判断标准是职责是否平台化、是否跨业务复用。

### 10.3 换主题不丢能力（长期硬规则）

AqTide 的核心能力由 `source/core/` 平台基础设施和 `modules/` 官方业务模块共同组成。认证与用户能力必须在 `modules/user/`，博客在 `modules/blog/`，论坛在 `modules/forum/`，AI 在 `modules/ai/`；主题只能负责 Discuz 式页面表现、模板、布局、样式和交互。更换主题后，登录注册、博客、论坛和 AI 不能消失或失效；如果换主题就没有业务能力，说明实现放错了层。

以后新增业务必须先放入对应 Module，由 `source/app/` 负责入口编排，由 Theme 消费安全 Context、路由、语言和 Theme API 进行展示。插件只能通过 Public API、Event、Hook、Contract 在这些能力之上扩展，禁止把 Blog、Forum、AI、认证的主实现复制到主题或插件里，也禁止主题直接查库、调用业务 Service 或执行最终权限判断。

典型组合：

```text
新增帖子功能：modules/forum/ 负责数据与流程
             source/app/site/ 负责入口编排
             extensions/themes/{id}/forum/ 负责页面表现
             admin/src/ + source/app/admin/ 负责后台管理界面与接口
```

每次开工前必须在开发记录或任务说明中写清：允许修改项、冻结项、功能归属目录、跨层调用方向和验证方式。

## 10. AqTide 固定技术方向

- 自研轻量 PHP 架构，不迁移到 Laravel / Hyperf。
- 网站前台：PHP SSR Theme + AqTpl。
- 管理后台：独立 Vue 工程 `/admin/`，生产构建到 `/public/static/admin/`。
- APP / 第三方客户端：稳定 Public API。
- 生产优先 Lazy Load、ClassMap、OPcache、编译缓存、manifest，避免每请求全目录扫描。
- 数据库、缓存、Session、安全、设置、权限等统一走平台能力。

## 10.1 公共静态资源目录固定

`/public/static/` 是部署时唯一的公共静态资源根，顶层只保留职责明确的分类目录，禁止把文件直接平铺在此处：

```text
admin/      Vue Admin 构建产物
css/        业务/公共样式与字体公共引用入口
fonts/      字体包（字体文件、字体包自身 CSS 与说明）
image/      图片资源
js/         所有浏览器 JavaScript
vendor/     必须原样保留的第三方浏览器资源
```

- CSS 只能放入 `css/`；JavaScript 只能放入 `js/`；图片只能放入 `image/`。**字体包是例外**：`fonts/{包名}/` 可以同时存放该包的字体文件、官方/适配 CSS 与说明，保持可整体覆盖升级。
- 字体公共引用入口固定为 `css/fonts/fonts.css`，它只负责 `@import` 各 `fonts/{包名}/` 内的字体包 CSS；不得把各包 CSS 拆散移动到 `css/fonts/`。
- 资源包按真实来源或能力创建一层稳定目录，例如 `fonts/alibaba/`、`fonts/fontawesome/`、`fonts/pixel-lcd-7/`；禁止带版本号目录和所有资源无限平铺。
- 需要升级字体包时，保持稳定目录名，直接替换该字体包目录内的 CSS 与字体文件；页面统一入口不改，后续后台上传更新也写入同一稳定目录。
- 新增、迁移或调用静态资源前，先检查既有目录职责、调用路径与生产 Web Root；不要为了本地电脑已安装字体绕过项目资源。
- 主题模板归属 `extensions/themes/{id}/` 根目录功能目录；主题 CSS、脚本、图片和字体分别归属 `extensions/themes/{id}/static/css/`、`static/js/`、`static/images/`、`static/fonts/`，不得放入 `public/static/` 等系统公共资源目录，由主题引擎加载和编译。
- 默认主题描述文件使用 `default_*.json`；`default` 固定不变，`*` 为可自定义部分，标准示例为 `default_aqtide.json`，不得改回通用 `manifest.json`。这条只针对主题描述文件；AEC 扩展包根目录的 `manifest.json` 是独立的安装包格式。
- 主题 CSS 编译缓存统一进入 `storage/cache/theme/css/`；不得使用 `data/cache/`，不得把主题源文件或主题编译缓存当作系统 CSS 放入 `public/static/css/`。

## 11. 设置和后台入口

- 用户可变设置不写死在代码，不要求站长手改 `aq-config.php`。
- 实际设置值以数据库为真源，统一走 Settings Service；缓存只是可重建副本。
- 默认后台入口 `/aq-admin`；后期自定义入口由 Settings Platform 的安全设置管理，只允许超级管理员修改。
- 旧后台地址直接 404，不通过重定向泄漏真实入口。
- 当前历史代码仍有 `admin.entry` 配置漂移，后续碰到该逻辑时必须迁回 Settings Platform，禁止继续扩散。

## 12. 安全默认开启

### P0 首帧稳定与认证门

- 登录、安全验证、权限门和会话恢复必须先渲染稳定的中性壳层，禁止受保护页面与安全验证页互相闪现。
- 固定首帧尺寸和背景层级；异步检测只能更新状态，不能通过反复移除/插入布局制造闪屏、抖动或跳位。
- 新增后台入口、路由守卫、异步首屏数据或全局样式前，必须回归普通刷新、强制刷新、同标签恢复、凭证过期、新标签页和网络短暂失败。

- 外部输入默认不可信；SQL 使用预处理；HTML 默认转义。
- `member` 永远不能访问后台页面/Admin API。
- active administrator / super_administrator 也必须逐请求校验数据库真实状态和 Capability。
- Secret 不写日志、不回传前端、不进入普通编译缓存。
- CSRF、Session、Rate Limit、Password、Audit Log 走统一能力。
- Plugin/Theme 安装必须校验签名、路径和包边界，禁止覆盖 Core。

## 13. 每次修改固定流程

1. 读全部项目 Skill、规则 + `bug.md`。
2. 搜索现有实现，不重复造轮子。
3. 明确允许改动和冻结项。
4. 按四大原则设计。
5. 修根因，不删功能，不叠补丁。
6. 复杂代码写成对注释和清楚文件头。
7. 用户指出的回归必须增加回归测试。
8. 跑专项测试。
9. 跑 `php tools/audit.php`。
10. 更新 `updata-log.md`、`updata-log-dev.md`；有 Bug 修复就同步 `bug.md`。
11. 同版本构建 dev + release 两个包并检查正式包边界。

## 14. 新准则以后怎么加入

用户提出新的长期规则时：

- 高频总原则：更新本 `AGENTS.md`。
- 详细规则：更新 `/docs/rules/` 对应文件。
- Agent 执行步骤：更新 `/.agent-skills/aqtide-project/SKILL.md`。
- 可以机器判断：更新现有 `tools/check-*.php`，优先增强已有检查器，不为一条小规则新建一堆脚本。
- 不允许只在聊天里“记住”。

## 15. 主题、模板与 CSS 系统规则

- 系统负责 AqTpl 编译、导航/循环/分页/权限判断能力、模板层级和公共模板入口；这些是主题调用的系统能力，不把默认主题的具体页面模板复制到 `source/app/site/templates/`。
- 默认主题的具体页面模板、公共模板和业务模板直接归属 `extensions/themes/default/` 根目录；其他主题也直接在 `extensions/themes/{id}/` 根目录按同名文件覆盖，查找顺序为当前主题、父主题、默认主题。不要在主题根目录再创建 `templates/` 包装层。
- 主题根目录按 `common/`、`site/`、`forum/`、`blog/`、`ai/`、`user/`、`error/`、`layouts/`、`units/`、`presets/`、`i18n/` 和 `static/` 分类；`static/` 内固定使用 `images/`、`fonts/`、`css/`、`js/`，其中 `static/css/common`、`static/css/forum`、`static/css/blog`、`static/css/ai` 等目录按能力域组织，禁止主题资源无限平铺。
- 主题描述文件遵守 `default_*.json` 规则，默认主题使用 `default_aqtide.json` 作为示例；`*` 可以由主题开发者自定义。
- 主题 CSS 源文件只在主题目录内维护，主题 CSS 编译缓存只在 `storage/cache/theme/css/` 维护；`storage/cache/template/` 继续保存 AqTpl 编译结果。
- 主题公共设计变量统一放在主题自己的 `static/css/common/`，业务 CSS 只消费稳定语义变量，不重复写死同一职责的颜色、间距、圆角、阴影和字体值；后台可编辑变量统一走 Settings Service / 数据库，保存后使主题 CSS 缓存失效并重新编译。
- Vue Admin 是独立后台视觉系统，源代码在 `/admin/`、构建产物在 `/public/static/admin/`；后台 CSS 不进入前台主题，前台主题 CSS 也不进入 Admin。
- 主题架构迁移必须以新方案替换旧方案；验证完成后删除旧 `manifest.json` 主题读取、旧 `views/` / `fragments/` 模板入口、旧主题 CSS 入口和兼容 fallback，不保留新旧两套运行时实现。旧方案只能留在 Git 历史、迁移说明和更新记录中；后续新功能只能使用新结构。

### 15.1 主题模板语法与 AqUnit（长期硬规则）

- AqTide 主题始终采用 Discuz 风格的“模板语法 + HTML + CSS + JS”开发方式：主题负责页面结构、视觉样式和浏览器交互，核心业务不写进主题。即使模板文件使用 `.php` 后缀，也只能使用 AqTpl 和标记语言，禁止原生 PHP。
- AqTpl 使用自己的安全白名单语法，保留布局/区块、条件、循环、语言、命名路由、主题资源、Hook/Area、CSRF 和安全变量输出；`{view xxx}` 是独立 View，`{template xxx}` 是可读的模板引用，`{embedview xxx}` 是编译期内嵌，`{unit common/xxx}` 是主题组件调用。同时支持 HTML 注释式 `<!--{if ...}-->`、`<!--{loop ...}-->`，让 HTML 结构保持可读。普通 HTML、class、静态文案和 CSS/JS 仍然直接写，不要求标签化；动态属性使用 `{$item[url]}` 或 `{$item.url}` 并自动转义。
- `{unit common/xxx}` 固定调用当前主题链中的 `units/common/xxx.php`。Unit 编译期展开、继承安全 Context、允许有限嵌套，并由 Core 统一做路径边界、循环引用、原生 PHP 和输出转义检查。Unit 不查数据库、不访问 Container、不调用业务 Service、不实现权限/认证/发布等业务规则。
- Discuz 源码和模板包只作为目录组织、公共模板和组件调用的参考；不复制 `eval`、任意 PHP 表达式或历史兼容指令。新增模板指令必须有真实、重复、可测试的表现需求，优先使用 AqUnit，禁止为了“像 Discuz”把 AqTpl 复杂化。
- 默认主题必须完整演示公共头尾、站点、博客、论坛、AI、用户、错误页、列表/卡片/状态组件和响应式资源；默认主题是模板开发参考，不是 Blog/Forum/AI/User 能力的实现位置。换主题后这些核心能力必须继续存在。
- 如果插件或主题需要扩展表现，使用 Theme API、Public API、Event、Hook 或 Contract；需要新增模板能力时修改 Core 编译器和测试，不在单个主题里私建第二套组件引擎。
