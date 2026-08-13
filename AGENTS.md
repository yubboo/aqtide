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

## 11. 设置和后台入口

- 用户可变设置不写死在代码，不要求站长手改 `aq-config.php`。
- 实际设置值以数据库为真源，统一走 Settings Service；缓存只是可重建副本。
- 默认后台入口 `/aq-admin`；后期自定义入口由 Settings Platform 的安全设置管理，只允许超级管理员修改。
- 旧后台地址直接 404，不通过重定向泄漏真实入口。
- 当前历史代码仍有 `admin.entry` 配置漂移，后续碰到该逻辑时必须迁回 Settings Platform，禁止继续扩散。

## 12. 安全默认开启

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
