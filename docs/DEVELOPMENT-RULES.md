# AqTide 项目开发硬规则

本文件是 AqTide 从 0.1.30 起进入后台、用户、论坛、博客、AI、扩展等正式模块开发后的项目级硬规则。

本规则同时约束人工开发与 AI 开发。除非架构评审明确修改本文件，否则后续功能开发不得自行改变这些边界。

> 目标不是“目录越多越专业”，而是：边界明确、功能聚合、容易定位、容易维护、容易优化、容易扩展、默认安全。

## 一、目录自治：一个目录只负责一种能力

每次新增文件前，必须先确定它属于哪个生命周期与能力边界：

```text
source/core/       平台通用核心能力
source/app/        site / admin / api / console 运行入口与界面编排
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

## 十一、自动审核

开发包统一执行：

```bash
php tools/audit.php
```

其中 `tools/check-architecture.php` 专门检查：

- 顶级目录白名单。
- 官方 Static 归口。
- 禁止 Module / App / Core 私建 CSS / JS / Static / Assets 目录。
- `public/static/` 固定子目录。
- 正式开发区域的中文职责与关联路径注释。
- 关联路径是否真实存在。
- 可疑的小文件爆炸提示。

自动化不能判断所有“文件是否应该拆分”的语义，因此文件粒度还必须经过 `docs/CODE-REVIEW.md` 人工审核。

## 十二、规则修改

这份规则属于项目架构基线。

以后如果确实需要改变目录或职责边界，必须：

1. 先说明现有边界为什么不足。
2. 修改本文件与 `docs/ARCHITECTURE.md`。
3. 同步修改自动审核。
4. 再进行代码迁移。

禁止先把文件随意放进去，再用“已经这么写了”倒逼架构接受。


## 十、稳定功能冻结与回归保护

### 10.1 小改动只能动小边界

当需求是“调一点间距、改一段提示、修一个按钮”时，默认把其他已经验收的行为视为冻结状态。

修改前必须先列出：

1. 本次允许变化的行为。
2. 本次必须保持不变的行为。
3. 直接负责该行为的唯一 CSS / JS / PHP 位置。

禁止因为“顺便优化”“代码更漂亮”“以后可能用到”而重写无关逻辑。

### 10.2 同一职责只保留一个主实现

新增任何 CSS / JS 前必须先搜索同名或同职责代码。

- 同一组件尺寸不能在多个无关版本区块里反复覆盖。
- 同一按钮不能绑定两套事件委托。
- 同一页面状态不能同时由 PHP、两个 JS 状态变量互相抢写。
- 能修改原规则时，不允许在文件末尾再追加一套 `!important` 或更高优先级选择器“压住旧代码”。

确实存在历史重复时，应在当前修改范围内删除失效或冲突源，并补自动检查。

### 10.3 首屏不允许 hydration 位移

服务器能够确定的首屏视觉状态必须直接输出到 HTML：例如安装阶段、进度百分比、选中状态、展开状态。

禁止以下模式：

```text
HTML 先画默认位置 → JS 启动 → 再把元素移动到真实位置
```

这会造成刷新抖动、进度条倒跑和布局闪动。

硬刷新时普通内容区禁止 `translate / scale` 入场动画；需要动态效果时，仅用于用户点击后的无感步骤切换或真实状态向前变化，并且不得影响布局几何。

### 10.4 回归问题必须变成测试

用户明确指出“以前没有、后来出现”的问题属于回归缺陷。

修复后至少加入一条自动审核，验证对应行为，例如：

- 首屏进度值由服务端直接输出，刷新不从错误默认值重播。
- Installer 不调用浏览器 `reportValidity()` 原生气泡。
- 数据库测试错误结果不能在渲染后又被清空。
- 同一密码显隐逻辑只有一个事件入口。

以后任何版本若破坏这些边界，`php tools/audit.php` 必须直接失败。
