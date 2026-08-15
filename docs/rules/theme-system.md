<!-- 文件说明：AqTide 主题描述文件、系统模板、主题覆盖、CSS 归属与编译缓存规则。 -->
# AqTide 主题、模板与 CSS 归属规则

## 1. 主题描述文件命名

- 不使用通用名称 `manifest.json` 作为 AqTide 主题描述文件。
- 默认主题描述文件必须使用 `default_*.json` 命名；`default` 固定不变，`*` 为主题方可自定义的名称。
- 默认主题的标准示例为 `default_aqtide.json`，也允许 `default_modern.json`、`default_black.json` 等明确名称。
- 以上命名规则只约束主题描述文件；AEC 扩展包根目录的 `manifest.json` 属于独立的扩展包安装格式，不得与主题描述文件混用或互相替代。
- 主题引擎必须按已声明的主题描述文件解析主题身份、父主题、模板、样式、脚本、图片、预设和设计变量；不得依赖聊天约定或扫描任意 JSON。

## 2. 默认主题模板与主题覆盖

- 系统提供 AqTpl 语法、模板数据上下文、公共导航、权限判断、条件判断、循环、分页、模板层级和公共模板入口。
- 默认主题的具体页面、布局、公共模板和业务模板直接放在 `extensions/themes/default/` 根目录；不得再创建 `templates/` 包装层，也不得复制到 `source/app/site/templates/`。
- 普通主题开发者也直接在 `extensions/themes/{id}/` 根目录按同名路径覆盖需要改变的模板，不需要重新实现全站导航、用户菜单、数据循环、权限判断或基础模板语法。
- 模板查找顺序固定为：当前主题同名模板 -> 父主题同名模板 -> 默认主题同名模板；不保留旧系统模板 fallback。
- 父主题/子主题必须校验 ID、路径和循环；标准发布关系按一层父主题和一层子主题维护，不鼓励无限多级继承。
- 主题模板只负责表现，不得查询数据库、读取敏感配置或自行建立业务数据加载器。
- AqTpl 的条件、循环、输出转义和系统标签由 Core 统一编译；主题只使用稳定的系统能力和扩展点。

### 2.1 Discuz 风格模板与 AqUnit 组件

- AqTide 主题采用“模板语法 + HTML + CSS + JavaScript”的开发方式，主题模板是表现层，不是 PHP 业务层。模板文件即使使用 `.php` 后缀，也只能写 AqTpl 和标记语言，禁止原生 PHP。
- 模板不要求把每一段 HTML 都改写成 AqTpl：普通 HTML 结构、class、静态文案和 CSS/JS 引用按 HTML 直接书写；只有动态值、条件、循环、模板调用、组件、语言、Hook 等需要系统处理的部分才使用标签。动态属性使用 `{$item[url]}` 或 `{$item.url}`，输出仍由 Runtime 自动转义。
- 设计方向参考 Discuz 的模板、公共模板和 `cell/cells` 组件组织方式，但不复制其 `eval`、任意 PHP 表达式和历史兼容语法。AqTide 使用自己的 AqTpl 语法，保持白名单、自动转义和可审计。
- `units/` 是主题可复用组件模板目录。使用 `{unit common/navigation}` 调用 `units/common/navigation.php`；Unit 在编译期展开，继承当前安全 Context，可嵌套，不能声明 `layout`，也不能查询数据库、调用 Service 或读取 Container。
- `{view xxx}` 适合独立渲染的 View，`{embedview xxx}` 适合普通模板的编译期内嵌，`{unit common/xxx}` 专门表示主题组件。三者都不接受动态路径或任意参数；需要业务数据时由 App/Module 提供 Context。
- 默认主题必须提供完整的布局、公共模板、站点、博客、论坛、AI、用户和错误页示例，并用 AqUnit 展示可复用导航、卡片、列表、状态区等表现方式。默认主题是参考实现，不能成为业务模块的依赖。
- 当前 AqTpl 只保留布局/区块、View/Unit、条件、循环、语言、命名路由、主题资源、Hook/Area、CSRF 和安全变量输出等稳定能力。只有出现真实、重复、可测试的主题需求时才增加新指令，不为兼容 Discuz 历史边角语法而复杂化编译器。
- 循环的主题写法统一为 `{loop $items $item}`、`{loop $items $key $item}` 和 `{/loop}`；`each` 只作为历史模板兼容别名，不在默认主题和新文档中使用。
- 新的可复用主题能力优先做成 Unit；需要跨主题或插件注入时使用稳定的 Theme API、Hook、Event、Public API 或 Contract。不得在某个主题内偷偷建立第二套组件引擎。

## 3. 主题目录必须按能力分类

主题禁止把 CSS、模板、脚本和图片全部平铺在根目录。主题目录按职责使用稳定子目录：

```text
extensions/themes/default/
├── default_aqtide.json
├── common/
├── site/
├── forum/
├── blog/
├── ai/
├── user/
├── error/
├── layouts/
├── static/
│   ├── images/
│   ├── fonts/
│   ├── css/
│   │   ├── common/
│   │   ├── site/
│   │   ├── forum/
│   │   ├── blog/
│   │   ├── ai/
│   │   └── editor/
│   └── js/
│       ├── common/
│       ├── forum/
│       ├── blog/
│       └── ai/
├── units/
├── presets/
└── i18n/
```

- `common` 只放全站公共头部、底部、导航、变量和公共组件。
- `forum`、`blog`、`ai` 等目录只放对应业务区域的主题表现。
- 页面公共样式使用 `common.css`；区域首页、详情、发帖等使用 `index.css`、`thread.css`、`post.css` 等语义名称。
- 禁止使用 `new.css`、`style2.css`、`temp.css` 等无法说明职责的名称。

## 4. CSS 归属边界

- `public/static/css/` 只放与具体主题无关的系统级 CSS 能力，例如基础重置、无障碍工具类和稳定的公共样式契约。
- 主题颜色、主题变量的实际值、页面布局、头部、底部、导航、卡片、论坛、博客、AI 和编辑器的视觉样式，必须放在对应主题的 `static/css/` 下。
- 默认主题也必须遵守这个规则，不能因为是官方主题就把主题样式放回 `public/static/css/`。
- Module 可以定义页面语义和样式入口，但 Module 不得在 `public/static/css/` 里私建主题视觉样式；模块视觉由活动主题提供。
- Vue Admin 继续独立使用 `/admin/` 源码和 `/public/static/admin/` 构建产物，不加载前台活动主题样式。

## 5. 主题 CSS 编译缓存

- 主题 CSS 源文件只能位于 `extensions/themes/{id}/static/css/`；主题 JavaScript 源文件只能位于 `extensions/themes/{id}/static/js/`。
- 主题运行时图片和字体只能位于 `extensions/themes/{id}/static/images/`、`extensions/themes/{id}/static/fonts/`，由主题资源路由受控输出；主题预览图等描述资源可以保留在主题根目录。
- 主题 CSS 编译缓存必须统一位于项目既定的 `storage/cache/theme/css/`。
- 禁止使用 Discuz 的 `data/cache/`，也禁止把主题编译结果伪装成系统源 CSS 放入 `public/static/css/`。
- 编译缓存按主题 ID、父子主题链、设计变量版本和内容哈希隔离；缓存可以重建，不属于站点永久数据。
- 主题安装、切换、升级或设计变量保存时重新编译；正常请求不得反复扫描主题目录。
- 模板编译缓存继续使用 `storage/cache/template/`，普通数据缓存继续使用统一 Cache Service 的 `storage/cache/data/`。

## 6. 主题变量与后台修改

- 主题公共设计变量统一放在主题自己的 `static/css/common/`，推荐使用语义化的 CSS Custom Properties；颜色、间距、圆角、阴影、字体和层级等重复值不得在各业务 CSS 中重复写死。
- 主题变量使用 AqTide 约定的命名空间和稳定语义名；`forum/`、`blog/`、`ai/` 等能力样式只能消费公共变量，不能各自重新定义同一职责的全局变量。
- 系统级 CSS 只提供与主题无关的基础能力和变量契约；具体主题的变量值、视觉效果和组件实现始终由对应主题维护，默认主题也不例外。
- 后台可编辑的主题变量，其持久化真源必须是 Settings Service / 数据库；CSS 文件和编译缓存都是可重建副本，不能要求站长手改 PHP、CSS 或 `aq-config.php`。
- 后台保存主题变量、切换主题或升级主题后，主题引擎必须使对应的 CSS 编译缓存失效并重新生成；正常请求只读取 `storage/cache/theme/css/`，不得每次扫描主题目录。
- 模板可以使用 `{theme-static images/path.svg}` 或 `{theme-static fonts/package/name.woff2}` 调用主题资源；当前主题缺失时按当前主题 -> 父主题 -> 默认主题查找。
- Vue Admin 是独立的后台视觉系统，使用 `/admin/` 源码并构建到 `/public/static/admin/`；后台 CSS 不放入前台主题目录，前台主题 CSS 也不反向污染 Admin。

## 7. 迁移必须替换旧方案

- 主题系统迁移的目标是“新方案替换旧方案”，不是让旧 Loader、旧描述文件、旧模板目录和新实现长期并行。
- 迁移完成并通过回归验证后，必须从运行代码和正式包中移除旧的主题 `manifest.json` 读取、旧的 `views/` / `fragments/` 模板入口、旧的主题 CSS 入口以及旧兼容分支。
- 旧方案只允许保留在 Git 历史、迁移说明和更新记录中；不得作为可执行代码、默认示例、运行时 fallback 或主题开发者可复制的目录继续存在。
- 如果必须兼容已安装的旧主题，只允许提供一次性的升级转换或明确失败提示；禁止新旧两套主题格式同时读取，避免后续功能继续沿用旧方案。
- 迁移后的新功能、新主题和新测试只能引用新目录、新描述文件、新模板入口和新缓存位置；审查与 Audit 必须检查旧运行路径是否已删除。
