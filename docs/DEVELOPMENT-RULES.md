# AqTide 项目开发硬规则

本文件是 AqTide 从 0.1.30 起进入后台、用户、论坛、博客、AI、扩展等正式模块开发后的项目级硬规则。

本规则同时约束人工开发与 AI 开发。除非架构评审明确修改本文件，否则后续功能开发不得自行改变这些边界。

> 目标不是“目录越多越专业”，而是：边界明确、功能聚合、容易定位、容易维护、容易优化、容易扩展、默认安全。

## 一、目录自治：一个目录只负责一种能力

每次新增文件前，必须先确定它属于哪个生命周期与能力边界：

```text
source/core/       平台通用核心能力
source/app/        site / admin / api / console 运行入口与界面编排
admin/             唯一 Vue 管理后台源码，不属于前台主题
build/             本机生成的正式部署 ZIP 与校验文件，不进入版本控制
source/function/   少量无状态通用函数
source/i18n/       官方服务端主语言数据
modules/           官方业务模块
extensions/        第三方插件与主题
public/static/     正常运行时唯一公共静态资源根
storage/           运行数据、缓存、日志、私有数据与上传
install/           独立首次安装器，可物理删除
```

禁止为了一个新功能随意新增顶级目录。

禁止同一能力散落到多个没有明确边界的目录中。

例如管理员登录属于 Admin 运行面，应优先聚合在 `source/app/admin/`，不能同时把登录控制放 Admin、失败计数放另一个业务目录、表单验证再单独开一个目录，导致维护时跨多个位置寻找。

## 二、模块化不等于文件碎片化

### 2.1 一个文件能清楚承担，就不要强拆

如果一块功能在一个文件内仍然职责清晰、规模合理，应保持聚合。

禁止为了“看起来像框架”把一项功能机械拆成：

```text
Controller
Service
DTO
Validator
Guard
Policy
Handler
Factory
```

除非这些对象已经存在真实、独立、可复用的生命周期。

### 2.2 同一功能确实需要拆分时，文件必须相邻、同前缀

优先使用有明确语义的同前缀名称，例如：

```text
AdminAuth.php
AdminAuthSession.php
AdminAuthRateLimit.php
```

当拆出的第二、第三文件仍然属于同一职责，而额外语义名称只会制造长文件名时，允许：

```text
AdminAuth.php
AdminAuthOne.php
AdminAuthTwo.php
```

规则：

- 主文件必须是不带序号的基准文件。
- `One / Two / Three` 只能用于同一功能的连续伴随文件。
- 不允许把互不相关的能力仅为了放在一起而使用 `One / Two`。
- 拆到大量连续文件时，说明职责已经过大，应重新评审模块边界，而不是继续 `Four / Five / Six`。

### 2.3 少量文件可以平铺，但不能全部无限平铺

一个小功能域中少量入口、服务、路由文件可以直接平铺，便于定位，例如：

```text
source/app/admin/
├── Admin.php
├── Auth.php
├── Dashboard.php
└── routes.php
```

当某一功能已经形成明显独立子域时，再建立一层子目录。

禁止两种极端：

- 一个小功能建立五六层目录。
- 一个大功能把几十个无关文件全部平铺在同一个目录。

## 三、依赖方向固定，不允许反向侵入

```text
App ─────► Core
App ─────► Modules
Modules ─► Core
Plugins ─► Public API / Event / Hook
Themes ──► AqTpl Theme API
```

硬规则：

- Core 永远不能认识 Forum / Blog / AI 等具体业务。
- Module 不复制 Database / Cache / Session / Security / i18n 等 Core 能力。
- Admin 只是管理界面与编排层，不能复制 Forum / User 等 Module 的业务逻辑。
- 跨 Module 调用优先通过稳定 Service / Contract / Event，禁止读取另一个 Module 的内部实现文件。
- Theme 不访问数据库、Container、文件系统和敏感配置。

## 四、静态资源只有既定归口

正常运行时唯一官方公共静态资源根：

```text
public/static/
├── css/
├── js/
├── image/
├── font/
└── vendor/
```

Installer 唯一例外：

```text
install/static/
```

因为 Installer 安装完成后可整体物理删除。

禁止新增：

```text
source/app/**/css/
source/app/**/js/
source/app/**/static/
source/core/**/static/
modules/*/static/
modules/*/assets/
public/static/modules/
public/static/plugins/
public/static/themes/
```

官方后台资源应继续使用：

```text
public/static/css/admin.css
public/static/js/admin.js
```

只有当单个资源真实增长到需要独立维护时，才允许使用同前缀伴随文件，例如：

```text
admin.css
admin-editor.css

admin.js
admin-editor.js
```

禁止把一个后台页面一次拆成几十个只有几行的 CSS / JS 文件。

第三方 `extensions/` 自身的包内资源属于扩展包边界，不受官方 Module 静态资源归口限制，但安装时必须受 Package 安全规则约束。


### 4.1 官方界面禁止内联 CSS / JavaScript

这是产品级硬规则，不是 Installer 临时约定：

- PHP / HTML / AqTpl 模板禁止 `<style>...</style>`。
- 模板禁止 `style="..."` / `style='...'` 内联样式属性。
- 模板禁止无 `src` 的 `<script>...</script>` 业务脚本。
- 模板禁止 `onclick`、`onchange`、`onload` 等 HTML 事件属性。
- 官方样式只能进入既定外部 CSS：正常运行时 `public/static/css/`，Installer `install/static/*.css`。
- 官方行为只能进入既定外部 JS：正常运行时 `public/static/js/`，Installer `install/static/*.js`。
- 服务端已经知道的首屏进度、选中、展开、状态值，优先输出 class / `data-*`；由外部 CSS / JS 消费，不用内联 `style` 传值。
- 外部 JS 可以处理真正的运行时状态，但不得在首屏加载后把服务端已知状态从默认值“补写”到真实值；这类写法会制造刷新闪动、布局抖动和 CSP 冲突。

如果某个第三方 SDK 只能通过内联脚本接入，必须先走架构评审并建立受控适配层；局部页面不得自行开例外。

## 五、文件头必须告诉维护者“这是什么、跟谁有关”

正式业务开发中的关键 PHP / JS / CSS 文件必须使用中文文件头说明，至少包括：

```text
主要职责：
- 这个文件负责什么

关联文件：
- /真实/路径/文件.php
- /真实/路径/文件.js
```

必要时可补：

```text
调用方：
注意事项：
安全边界：
```

关联文件只写直接重要关系，不允许为了“完整”列几十个间接依赖。

关联路径必须是真实项目路径；移动文件时必须同步更新关联注释。

## 六、关键流程中文注释必须有始有终

复杂 PHP / JavaScript 使用：

```php
// ==================== 开始：管理员登录 ====================
...
// ==================== 结束：管理员登录 ====================
```

CSS 使用：

```css
/* ==================== 开始：后台基础布局 ==================== */
...
/* ==================== 结束：后台基础布局 ==================== */
```

规则：

- 开始与结束必须成对。
- 注释说明“为什么/边界是什么”，不要逐行翻译代码。
- 普通一两行显而易见逻辑无需制造注释噪音。

## 七、同一能力只允许一套实现

以下基础设施必须复用 Core，禁止页面/模块各写一套：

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
```

例如后台页面禁止自行重复写 `$_SESSION['admin']` 判断；必须走统一 Admin Auth / Permission 边界。

发现已有能力不够，应增强原能力或建立稳定接口，而不是在新页面旁边复制一套近似实现。

Installer 的 i18n 也属于唯一基础设施：

- Installer 所有面向用户的文字统一放在 `source/i18n/{locale}/install/lang_*.php`。
- 禁止新增 `install/languages/`、`install/lang/` 或其他平行语言目录。
- 新增或删除 Installer 语言 Key 时，`zh-CN / zh-TW / en-US` 必须保持同文件、同 Key 结构。
- 页面模板、JavaScript 与 PHP 业务逻辑不得为了方便重新硬编码一份可见文案；确需动态数值时使用 `{version}`、`{seconds}` 等受控占位符。
- Installer 参考 Discuz 的使用体验：`source/i18n/{locale}/install/lang_install.php` 直接定义 `$clang`、`lang_check.php` 直接定义 `$checklang`、`lang_database.php` 直接定义 `$dblang`；入口一次 `require`，模板与后端直接 `$clang['key'] / $checklang['key'] / $dblang['key']` 读取，禁止恢复二次语言加载器、嵌套数组、点号遍历或逐标签 helper 套娃。
- Installer 三个语言文件在显式定义变量后必须 `return` 同一数组，以兼容 AqTide Core i18n 与三语言一致性审核；禁止 `$GLOBALS`。Installer 不再保留 `aq_install_language()` / `aq_install_text()` 二次加载层。
- 语言文件属于随程序发布的受信 PHP 源码；用户输入、数据库值、网络错误等动态数据仍必须按 HTML / 属性 / JSON / URL 等实际输出上下文编码。语言变量进入 JavaScript 时必须 JSON 编码，不得把 HTML 转义结果跨上下文复用。


### 7.1 第三方插件 / 主题语言包归属自己的扩展目录

`source/i18n/` 只承载 AqTide Core、官方 App / Module、Installer 等**随核心发布**的官方语言数据。第三方扩展不得向核心语言目录写文件。

插件语言包放在插件自身目录：

```text
extensions/plugins/{plugin-id}/i18n/{locale}/lang.php
```

大型插件确有多个语言域时允许：

```text
extensions/plugins/{plugin-id}/i18n/{locale}/
├── lang.php
├── admin.php
└── validation.php
```

主题语言包放在主题自身目录：

```text
extensions/themes/{theme-id}/i18n/{locale}/lang.php
```

规则：

- 插件 / 主题安装、升级、卸载时，语言资源跟随扩展目录一起生命周期管理，核心目录零残留。
- 语言加载仍由 Core I18n 提供统一 API；扩展作者不得各写一套 `require lang.php`、缓存或 fallback 机制。
- Core I18n 内部必须按 `core / plugin:{id} / theme:{id}` 等来源域隔离，避免不同扩展都使用 `title`、`save` 等 Key 时互相覆盖。
- 当前语言缺失时由统一加载器按“当前 locale → 扩展声明默认 locale → 系统 fallback”处理；扩展模板不自行实现回退链。
- 扩展语言文件仍返回纯数组；不允许插件安装器把语言文件复制进 `source/i18n/`。
- 在 Core 扩展语言加载 API 正式实现前，禁止为了单个插件临时新增第二套语言加载器；应先扩展统一 I18n 能力。

## 八、数据库与静态文件同样遵守单一基础设施

- 数据库升级统一使用 Core Migration Engine。
- Module 结构统一使用模块根 `schema.php`。
- 禁止在 `source/app/admin/database/`、`modules/*/migrations/` 等位置另起数据库体系。
- Controller / View 不直接堆 SQL。
- 官方业务资源统一进入 `public/static/`，不允许 Module 自带第二套官方 Static。

## 九、目录/文件新增前必须回答六个问题

1. 这个文件属于哪个能力域？
2. 删除对应功能时，它是否应该一起删除？
3. 是否已经存在可以复用的文件或 Core 能力？
4. 这一块真的需要新文件，还是可以在现有同职责文件中完成？
5. 如果拆分，为什么不能保持在同一文件？拆出的文件是否同前缀、相邻、容易定位？
6. 资源、数据库、语言、缓存和安全逻辑是否仍然走项目统一基础设施？

任意一个问题无法清楚回答，都不应立即新增文件/目录。

## 十、架构优先于短期开发速度

不得为了“先跑起来”破坏以下长期边界：

- 随意增加顶级目录。
- 重复 CSS / JS / Session / Security / Database 实现。
- 把 Module 业务塞进 Core。
- 把 Admin 业务塞进 Module 内部或反向复制 Module。
- 一个功能拆成大量无意义微文件。
- 为减少当前几行代码而建立未来难以维护的跨目录依赖。

架构的目标是让 AqTide 后续能持续：

```text
维护
优化
提升性能
扩展能力
安全审计
商业化交付
```

因此“文件夹各管各的能力、关联功能尽量靠近、公共基础设施保持唯一”是长期硬边界。

## 十一、稳定基线与最小改动流程

用户已经验收正常的行为视为“冻结基线”。小改动必须遵守以下流程：

1. **先确认基线**：明确最近一个已验收版本/实现，先读现有代码与相关回归测试，不凭印象重写。
2. **写出允许改动项**：本次只允许修改用户点名的区域、状态或逻辑。
3. **写出冻结项**：与需求无关的布局、动画、交互、接口、数据流、i18n、响应式行为默认全部冻结。
4. **先搜索同职责实现**：CSS 选择器、JS 事件、PHP 状态所有权只保留一套；找到旧实现就修改源头，不在末尾叠覆盖补丁。
5. **修根因，不删功能**：遇到闪动、抖动、冲突时，不能靠删除已验收动画/交互“解决”；必须找到首屏状态、CSS cascade、重复监听、CSP、异步初始化等真实根因。
6. **检查最小差异**：完成后必须复核 diff；如果出现与需求无关的文件或大段重写，先撤回再重新做。
7. **把回归写进自动审核**：用户指出“以前正常现在坏了”的行为，修复后必须有机器可检查的门槛。

### 11.1 Installer 0.1.44 已验收顶部阶段进度基线

以下实现属于当前冻结基线，除非需求明确要求改变，否则后续 Installer UI 修改不得重构：

- 普通安装步骤只允许顶部一条统一阶段进度。
- 最终“正式安装事务”页面允许保留自己的真实事务进度、逐表创建成功和安装明细；它与顶部阶段进度是两个职责。
- 顶部阶段进度的**真实位置**由 PHP 输出 `data-progress`，外部 `install/static/install.css` 负责 `data-progress -> --aq-install-progress` 映射。
- 模板不得用内联 `style="--aq-install-progress:..."`，也不得靠首屏 JS `style.setProperty()` 把 0% 推到真实位置。
- 顶部粒子流、扫光、Thumb 呼吸属于已验收视觉功能，修刷新问题时不得删除。
- F5 / Ctrl+R / 直接访问时，真实位置第一帧即正确；外部 JS 初始化不得再次改变该几何位置。
- 只有用户真实执行“下一步”等向前状态变化时，才允许进度位置使用平滑过渡。
- 不再引入“墙上时钟相位、负 animation-delay、第二套 boot 补丁”等旁路方案；如果刷新再次异常，应先检查状态源、CSP、CSS 映射和重复初始化。

### 11.2 首屏刷新稳定判定

所谓“刷新稳定”不是“把动画全部关掉”，而是：

- 页面外壳、主内容、顶部真实进度位置在首帧与稳定帧几何一致。
- 已验收的装饰性连续动画可以继续存在，但不能把真实状态从错误位置重新播放到正确位置。
- 首屏禁止 `opacity: 0 -> 1`、默认 `translate/scale -> 0` 这类整页/主卡片入场补间。
- 服务器能确定的状态不交给 `DOMContentLoaded` / `load` 之后再修正。
- 修复刷新问题必须在真实浏览器中连续 F5 / Ctrl+R 验证，而不能只依赖静态代码判断。

## 十二、自动审核

开发包统一执行：

```bash
php tools/audit.php
```

其中 `tools/check-architecture.php` 专门检查：

- 顶级目录白名单。
- 官方 Static 归口。
- 官方模板禁止内联 `<style>` / `style=` / 无 `src` `<script>` / HTML 事件属性。
- 禁止 Module / App / Core 私建 CSS / JS / Static / Assets 目录。
- `public/static/` 固定子目录。
- 正式开发区域的中文职责与关联路径注释。
- 关联路径是否真实存在。
- 可疑的小文件爆炸提示。

自动化不能判断所有“文件是否应该拆分”的语义，因此文件粒度还必须经过 `docs/CODE-REVIEW.md` 人工审核。

## 十三、规则修改

这份规则属于项目架构基线。

以后如果确实需要改变目录或职责边界，必须：

1. 先说明现有边界为什么不足。
2. 修改本文件与 `docs/ARCHITECTURE.md`。
3. 同步修改自动审核。
4. 再进行代码迁移。

禁止先把文件随意放进去，再用“已经这么写了”倒逼架构接受。
