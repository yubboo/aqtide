<!-- 文件说明：AqTide 目录、文件粒度、依赖边界、注释和长期可维护性的详细硬规则。 -->
# AqTide 项目开发硬规则

本文件约束人工开发和 AI/Agent。除非明确修改规则，否则功能开发不得自行突破这些边界。

## 1. 骨架先清楚，再写业务

顶级目录职责固定：

```text
admin/             Vue 管理后台源码
bin/               CLI 入口
config/            部署级固定配置
docs/              分类开发文档
extensions/        第三方/可安装主题与插件
install/           可删除的一次性安装器
modules/           官方业务模块
public/            Web 入口与生产静态资源
source/core/       平台基础设施
source/app/        site/admin/api/console 运行编排
source/i18n/       官方服务端语言
storage/           缓存、日志、会话、上传等运行数据
tests/             自动测试
tools/             开发/审核/构建工具
```

禁止为一个小功能随意增加顶级目录。

## 2. 每个文件夹各管各的事

AqTide 采用模块化单体，但目录边界必须像成熟社区系统一样清楚：发生问题时能快速判断是 Core、Module、Theme、Admin、Installer 还是部署问题。

规则：

- 目录外层可以平铺**少量关键入口**，例如 `Module.php`、`routes.php`、主服务。
- 当出现多个真正不同的子能力时，再用一层子目录分类。
- 禁止一个目录几十个无关文件全部平铺。
- 禁止一个小功能建立五六层目录。
- 同一能力的代码尽量靠近，删除功能时应能一起删除大部分相关文件。

## 3. 文件粒度：不拆狠，也不做大杂烩

### 保持一个文件的情况

如果代码：
- 属于同一完整功能；
- 共享同一数据/生命周期；
- 通常一起修改；
- 规模仍可清楚阅读；

就优先保持一个文件。

### 应该拆开的情况

当一部分具有：
- 独立业务含义；
- 不同安全边界；
- 独立生命周期；
- 独立可替换/可测试实现；
- 修改原因明显不同；

才拆开。

例：

```text
License.php
LicenseGrant.php
LicenseRevoke.php
```

同一连续能力、语义后缀过长时允许：

```text
License.php
LicenseOne.php
LicenseTwo.php
```

`One/Two/Three` 只能同前缀、相邻、同一职责。拆到很多连续文件时必须重新评审，不继续机械增加数字文件。

## 4. 四大编程原则

所有代码先遵守 `/docs/rules/principles.md`：DRY、SRP、高内聚低耦合、OCP。

特别强调：
- SRP 不是“每个方法一个文件”。
- DRY 不是“所有相似代码都塞进万能 Helper”。
- OCP 不是“旧代码永远不能修”。
- 高内聚低耦合要求边界清楚，不是目录越多越解耦。

## 5. 依赖方向固定

```text
App ─────► Core
App ─────► Modules
Modules ─► Core
Plugins ─► Public Extension / Event / Hook / Contract
Themes ──► AqTpl Theme API
```

- Core 永远不能认识 Forum / Blog / AI。
- Module 不复制 Database / Cache / Session / Security / i18n / Settings / Permission。
- Admin 不复制 Module 业务逻辑。
- 跨 Module 通过稳定 Service / Contract / Event，不直接读取内部文件。
- Theme 不访问数据库、文件系统、Container 和敏感配置。

### 5.1 新功能放置规则

新增功能必须先判断“它是什么能力”，再决定文件位置。不要因为页面入口在前台、后台或主题里，就把完整功能全部写进对应目录。

```text
Core      = 跨业务的平台基础设施
App       = site/admin/api/console 入口与编排
Module    = 具体业务、业务数据、业务流程和业务规则
Theme     = 前台页面表现与主题资源
Admin     = 后台 Vue 界面；服务端接口仍由 PHP 保护
Plugin    = 可选的第三方扩展能力
Settings  = 站长可编辑配置的统一存储和校验
```

#### 应放入 `source/core/` 的内容

只有不包含具体业务概念、能够服务多个模块的平台能力才进入 Core，例如：数据库适配、Migration、Router、Request/Response、Cache、Session、CSRF、Security、Password、Rate Limit、Logger、i18n、AqTpl、Theme Engine、Settings、Permission、Queue、Extension 和文件边界校验。

Core 不得认识 Forum、Blog、AI、帖子、文章、积分、订单等业务。遇到具体业务需求，即使暂时只有一个页面使用，也先放对应 Module；未来确实形成跨业务平台能力时，再抽取稳定接口进入 Core。

#### 应放入 `modules/{id}/` 的内容

业务实体、Schema、Repository/Service、业务规则、业务路由、业务事件、业务 API 数据和业务测试都属于 Module。例如用户、论坛、博客、AI、媒体、搜索和通知。

Module 复用 Core 的 Database、Cache、Session、Security、i18n、Settings 和 Permission，不复制这些基础设施。跨 Module 通过稳定 Service、Contract 或 Event 连接，不直接读取其他模块内部文件。

#### `source/app/` 只做入口编排

`source/app/site/`、`source/app/admin/`、`source/app/api/`、`source/app/console/` 负责注册入口、组装 Context、调用 Module/Core 和适配 Response。复杂业务规则不得堆在 App Controller 或入口闭包中；入口应把业务交给 Module 或 Core 主实现。

#### Theme 只做表现

`extensions/themes/{id}/` 只放 AqTpl 模板、布局、公共头尾、页面结构、CSS、JS、图片、字体、主题语言和 presets。Theme 可以使用系统提供的 Context、命名路由、语言键、主题静态资源和安全展示状态，但不能查询数据库、访问 Container、读取敏感配置、调用业务 Service 或自行实现权限。

#### 换主题不能丢失系统能力

AqTide 的“核心能力”由平台 Core 与官方业务 Module 共同组成，不等同于 `source/core/` 一个目录。认证与用户能力必须独立于主题存在并放在 `modules/user/`，博客放在 `modules/blog/`，论坛放在 `modules/forum/`，AI 放在 `modules/ai/`；数据库、Session、CSRF、权限、队列等通用基础设施仍放在 `source/core/`。更换主题只能改变页面表现，不能导致登录、注册、博客、论坛或 AI 能力消失。

主题只消费 App/Module 提供的安全 Context、命名路由、语言和 Theme API；任何主题不得复制一套博客、论坛、AI 或认证业务实现。可选增强通过 `Public API`、`Event`、`Hook`、`Contract` 接入 `extensions/plugins/{id}/`，插件也不能覆盖 Core、Module 或主题主实现。以后设计跨层功能时，必须先确认“换主题后能力是否仍然存在”，若答案是否定的，说明业务放错了主题。

页面需求的正确拆分是：业务数据和规则放 Module，入口放 App，展示放 Theme。比如“新增帖子”不是把帖子逻辑写进 `forum.php` 主题模板，而是 Module 保存帖子、App 提供入口、Theme 渲染帖子。

#### Admin、Plugin 和 Settings

- `/admin/` 只放 Vue 后台页面、状态和请求交互；最终权限、参数校验、业务规则和审计必须在 PHP 服务端执行。
- `extensions/plugins/{id}/` 只放可选第三方能力，通过 Public API、Event、Hook、Contract 接入，不覆盖 Core、Module 或主题核心文件。
- 站长可编辑的站点名、链接、开关和视觉变量统一声明在 Settings Platform，实际值由数据库保存；Admin 负责编辑，App/Module 负责提供 Context，Theme 负责显示。
- 官方语言放 `source/i18n/`；主题语言跟随 `extensions/themes/{id}/i18n/`；插件语言跟随插件目录，禁止建立第二套语言目录。

#### 开工前快速判断表

| 需求 | 主归属 | 其他关联层 |
| --- | --- | --- |
| 换背景、卡片、导航、底部、响应式布局 | Theme | 必要时读取 App 提供的 Context |
| 新增帖子、文章、AI 会话、媒体记录 | Module | App 入口 + Theme 展示 + Admin 管理 |
| 新增缓存、权限、上传安全、队列能力 | Core | Module/App/Theme 按需消费 |
| 新增后台用户管理页面 | Admin Vue | PHP API + Permission + User Module |
| 新增站点可编辑配置 | Settings Platform | Admin 编辑 + App Context + Theme 展示 |
| 新增支付、第三方登录、外部同步 | Plugin 或对应 Module | Core 提供通用 Contract/安全能力 |

如果一个改动同时涉及多层，必须保留单向依赖：`Theme -> AqTpl Theme API`、`Admin Vue -> Admin API`、`Module -> Core`、`App -> Module/Core`，禁止反向依赖。

## 6. 前台 / 后台 / APP 三条线

- 前台：PHP SSR Theme + AqTpl。
- 后台：Vue SPA + PHP Admin API，Vue 不是权限边界。
- APP：稳定 Public API，与网站 Theme 无关；不建立 App Theme。

## 7. 静态资源归口

正常运行官方静态资源根：`/public/static/`。

Vue Admin 构建产物固定 `/public/static/admin/`；Vue 源码固定 `/admin/`。

Installer 唯一例外：`/install/static/`，安装后可整体删除。

禁止 Module / Core / App 私建第二套官方 static/assets。

主题是前台表现扩展，不属于系统公共静态资源的平铺目录。主题模板留在 `extensions/themes/{id}/` 根目录的功能目录中；主题 CSS、JS、图片和字体分别归档到 `extensions/themes/{id}/static/css/`、`static/js/`、`static/images/`、`static/fonts/`，由 Theme Engine 按主题和父主题关系加载；`public/static/css/` 只允许真正与主题无关的系统级 CSS 能力。

主题描述文件不使用 `manifest.json`。默认主题使用 `default_*.json`，`default` 固定不变，`*` 由主题开发者自定义，标准示例为 `default_aqtide.json`。AEC 扩展包根目录的 `manifest.json` 属于独立安装包格式，不与主题描述文件混用。

系统提供官方站点模板和 AqTpl 基础语法，负责条件、循环、导航、分页、权限和公共片段；主题只覆盖需要修改的同名模板。模板查找顺序为当前主题 -> 父主题 -> 系统官方模板。

#### 主题模板语法与 AqUnit

主题长期采用 Discuz 风格的“模板语法 + HTML/CSS/JS”开发模式，但使用 AqTide 自己的安全 AqTpl，不把业务逻辑塞进模板。普通 HTML 结构、class、静态文案和 CSS/JS 引用直接写；只有动态值、条件、循环、语言键、命名路由、主题资源、Hook/Area、CSRF、模板和组件调用才使用 AqTpl。可使用 `{view xxx}`、`{template xxx}`、`{embedview xxx}` 和 `{unit common/xxx}`。

`{unit common/xxx}` 对应主题 `units/common/xxx.php`，用于复用导航、卡片、列表、状态等表现组件；它由 Core 在编译期展开，继承安全 Context，支持嵌套并检查路径越界和循环引用。Unit 不接收动态路径，不执行原生 PHP，不查库、不调用 Service/Container、不判断最终权限。循环统一写 `{loop ...}`，`each` 仅作为旧模板兼容别名。

Discuz 压缩包只作为模板组织和组件调用的参考。AqTide 不复制 `eval`、任意 PHP 表达式和历史兼容指令；新语法只有在存在重复、稳定、可测试的表现需求时才增加，优先复用 AqUnit，避免把模板引擎复杂化。默认主题必须提供完整示例，其他主题只替换表现；认证、博客、论坛、AI 和所有业务能力仍由 Core/Module/App 提供。

主题编译 CSS 必须写入 `storage/cache/theme/css/`，不得写入 `data/cache/` 或 `public/static/css/`；`storage/cache/template/` 继续保存 AqTpl 编译缓存，所有运行缓存均可重建。
主题公共设计变量统一维护在主题 `static/css/common/`；后台修改变量必须通过 Settings Service / 数据库并触发主题 CSS 缓存失效和重新编译。Vue Admin 仍只使用 `/admin/` 源码与 `/public/static/admin/` 构建产物，不与前台主题 CSS 混用。
主题架构迁移完成后必须删除旧运行路径，不保留旧 `manifest.json` 读取、旧 `views/` / `fragments/` 入口或旧 CSS fallback；旧方案只能保留在历史说明中。兼容旧主题时使用一次性升级转换或明确失败提示，不建立双格式长期运行时。

### 7.1 `/public/static/` 职责与分类

`/public/static/` 顶层禁止文件平铺，只允许以下公共资源分类目录：

```text
admin/      Vue Admin 构建产物
css/        业务/公共 CSS 与字体公共引用入口
fonts/      字体包：字体文件、字体包自身 CSS 与说明
image/      图片
js/         所有浏览器 JavaScript
vendor/     必须原样保留的第三方浏览器资源
```

- CSS 不放入 `fonts/`，JavaScript 不放入 `css/` 或 `fonts/`，图片不混入字体目录；**但完整字体包是唯一例外**，`fonts/{包名}/` 可以保留该包自己的 CSS、字体文件和说明，保证整包覆盖升级。
- 字体公共入口固定为 `css/fonts/fonts.css`，只引用 `fonts/{包名}/` 的字体包 CSS；不得把各字体包的 CSS、Unicode 映射或 `@font-face` 拆散移动到 `css/fonts/`。
- 公共入口跨目录引用使用部署 Web Root 绝对路径，例如 `/static/fonts/alibaba/alibaba.css`；字体包内部引用同目录文件才使用相对路径，禁止用多层 `../../..` 路径耦合目录深度。
- 禁止在 `css/`、`js/`、`fonts/`、`image/` 内把不同来源资源无限平铺；也禁止为一个单文件建无意义多层目录。
- 字体包目录不写下载项目编号或版本号。升级时直接覆盖稳定目录中的同名字体文件与字体包 CSS；调用页面只引用 `css/fonts/fonts.css`，不能跟随版本改代码。
- 浏览器运行需要的字体必须随项目发布；本机安装字体只可用于开发预览，不能作为部署依赖。

## 8. 注释与文件头

关键文件必须有文件头：主要职责 + 直接关联文件。Markdown 第一行必须写文件说明。

复杂流程必须用相同标题的成对注释：

```text
开始：xxx
结束：xxx
```

不得只有开始没有结束；不得“开始：登录”配“结束：认证”。

注释解释职责、边界、为什么，不逐行翻译代码。

## 9. 同一基础能力只能一套

以下必须复用平台能力：

```text
Database
Cache
Session
CSRF
Security
Rate Limit
Logger
i18n
Filesystem
Queue
Extension
Template
Settings
Permission
```

已有能力不足时增强主实现，不在页面旁复制近似实现。

## 10. 设置系统

- 站长可变设置走 Settings Platform，实际值数据库为真源。
- `aq-config.php` 只保存部署/环境级固定信息。
- Module / Plugin 不直接操作设置表。
- 分类懒加载、请求内存缓存、可重建缓存；敏感 Secret 不进普通文件缓存。
- 后台自定义入口最终属于安全设置，不继续扩散历史 `admin.entry` 配置做法。

## 11. 数据库 / Migration

- 数据库结构统一走 Core Migration Engine / 模块既定 schema 机制。
- Controller / View 不直接堆复杂 SQL。
- 数据访问逐步通过稳定 Repository/Service 边界，避免业务绑定具体 PDO 细节。

## 12. Installer i18n 唯一来源

官方 Installer 文案统一：`source/i18n/{locale}/install/`。

禁止新建 `install/lang`、`install/languages` 等第二套语言系统。

`zh-CN / zh-TW / en-US` 同文件同 Key；模板和 JS 不重新硬编码平行文案。

## 13. 稳定基线与最小改动流程

用户已验收正常的功能默认冻结：

1. 先确认当前基线和测试。
2. 只改点名范围和必要关联代码。
3. **先搜索同职责实现**，找到主实现就修源头，不新建第二套。
4. **修根因，不删功能**、不关安全、不吞异常。
5. 不在文件末尾叠第三套 CSS/JS/PHP 补丁。
6. 回归必须增加自动测试。

### Installer 0.1.44 已验收顶部阶段进度基线

Installer 普通步骤顶部唯一真实阶段进度、服务端首屏状态、粒子/扫光/Thumb 等既有验收行为属于冻结基线；除非需求明确点名，不顺手重构或用删除动画代替修复。

### 首屏刷新稳定判定

服务器已经知道的进度、选中、尺寸和状态必须第一帧直接正确；不得依赖 DOMContentLoaded 后再从默认值补到真实值。装饰动画可以保留，但不能让真实状态从错误位置重新播放到正确位置。

### P0：前置校验与页面切换不得闪屏

- 任何登录、安全验证、权限门或会话恢复流程，首帧必须渲染稳定的中性壳层；不能先显示将被拦截的业务页，再通过 JavaScript 跳转，也不能先显示安全验证页再自动跳回目标页。
- 服务端知道的布局尺寸、背景层级、占位高度和初始状态必须直接输出；异步检测只能更新状态，不能让元素从 `display: none` 反复加入布局或让页面整体重新排版。
- 同标签页恢复、凭证失效、新标签页和新窗口必须分别验证；验证桥接期间使用固定占位和 `visibility`/`opacity` 状态切换，禁止可见内容闪现、抖动或跳位。
- 每次新增后台入口、认证门、路由守卫、异步首屏数据或全局样式前，必须先回归普通刷新、强制刷新、凭证有效、凭证过期、新标签页和网络短暂失败六种状态。

## 14. 性能默认要求

- Lazy Load / 按需初始化。
- ClassMap / OPcache / 编译路由 / 模块清单 / 设置缓存 / AqTpl 缓存优先。
- 禁止每请求无意义全目录 glob/scan。
- 禁止同请求重复查同一设置/权限/配置。
- 不为了抽象制造大量无价值小对象和跨层调用。

## 15. 安全默认要求

- 输入不可信、SQL 预处理、HTML 默认转义。
- Secret 不写日志、不回前端、不写普通可读缓存。
- Admin 页面/API 逐请求服务端 Permission。
- member 不进后台；停用管理员立刻失权。
- Session/CSRF/RateLimit/Password/Audit 统一能力。
- Upload/Package 做大小、MIME/签名、路径穿越和脚本执行边界检查。

## 16. docs 分类

`docs/` 根只保留 `README.md`，其他进入 `rules/arch/guide/installer/history/`。

新文件名短、职责明确；第一行写文件说明。

## 17. 更新日志 / Bug 知识库

- `updata-log.md`：用户级版本变化。
- `updata-log-dev.md`：开发实现细节和路径。
- `bug.md`：真实 Bug 根因和修法；修 Bug 前先查。

### Bug 家族编号

Bug 条目标题统一使用“英文稳定编号 + 中文问题说明 + 版本号”格式：

```text
WELCOME-FLICKER-1（安装器欢迎页/主内容区/闪屏/抖动类）— 首帧内容闪动（0.1.54）
WELCOME-FLICKER-2（安装器欢迎页/字体区域/字体切换闪屏类）— 强制刷新闪动（0.1.54）
FONT-PRELOAD-1（安装器欢迎页/字体资源/加载延迟类）— 首屏字体加载延迟（0.1.55）
```

英文编号用于稳定检索和递增；中文说明必须包含页面、具体位置、现象类别。同一现象或根因沿用同一前缀递增，不同根因或能力域建立新前缀；编号一旦发布不得复用。

## 18. 版本与双包

遵守 `/docs/rules/version.md`：`0.x.100 -> 下一 minor.0`。

每版本同时生成：

```text
AqTide-{version}-dev.zip
AqTide-{version}-release.zip
```

正式包白名单构建并通过 release boundary。

## 19. 自动审核

统一运行：

```bash
php tools/audit.php
```

机器检查不替代人工判断。尤其“是否过度拆分、目录是否真正高内聚”必须结合 `/docs/rules/review.md` 评审。
