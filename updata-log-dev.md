<!-- 文件说明：AqTide 开发包专用详细更新日志；记录每版本具体文件、路径、实现和验证。 -->
# AqTide 开发详细更新日志

## 0.1.54 — 项目开发守则与知识库

- `/install/template/page.php` 新增 `welcome-clock` 语义结构；`/install/static/install.js` 按秒对齐刷新本地时间，页面隐藏时降频，避免高频定时器卡顿；`/install/static/install.css` 使用项目内 `AqTide Pixel LCD7` 与轻量毛玻璃面板，并补齐移动端尺寸。
- 三个 Installer 语言包增加时间卡片无障碍标签；`tests/installer-welcome-layout.php` 增加结构、脚本与字体回归检查。
- `AGENTS.md`、`docs/rules/development.md`、`.agent-skills/aqtide-project/SKILL.md` 和 `bug.md` 固化 Bug 家族编号规则；当前欢迎页首帧问题登记为 `WELCOME-FLICKER-1`。
- `tools/check-architecture.php` 同步登记 `/public/static/fonts/`，避免字体目录被架构检查器误报。
- `/install/template/page.php`、`install.css`、`install.js` 增加 `welcome-fonts-pending/ready` 首屏字体闸门与 1.4 秒兜底；回归条目登记为 `WELCOME-FLICKER-2`。
- `/install/static/install.css` 仅在桌面媒体查询中把 `.welcome-overview` 与 `.welcome-runtime` 的区域自身 `top` 从 `-18px` 调整为 `-56px`；未使用 transform，不改变顶部 fixed 品牌/语言入口或中间盒子。

### 规则入口
- `/AGENTS.md`：重写为项目第一入口，加入四大编程原则、注释成对、双包、日志、Bug、docs 分类、文件夹骨架和文件粒度规则。
- `/.agent-skills/aqtide-project/SKILL.md`：扩充为完整执行手册，要求每次先读规则和 `bug.md`，再搜索源码、定义修改边界、测试和双包发布。

### 开发文档
- `/docs/README.md`：新增分类索引。
- `/docs/rules/principles.md`：新增 DRY / SRP / 高内聚低耦合 / OCP 四大编程原则。
- `/docs/rules/development.md`：整理目录职责、文件粒度、One/Two 命名、注释、基础设施唯一性、安全和性能规则。
- `/docs/rules/version.md`：固定 `0.x.100 -> 下一 minor.0` 与双包命名。
- `/docs/rules/package.md`：固定 dev/release 文件边界。
- 旧 docs 按 `/docs/arch`、`guide`、`installer`、`history/audit`、`history/ui` 分类迁移，缩短历史文件名。

### 日志与 Bug 知识库
- `/updata-log.md`：0.1.54 用户级更新记录，release 继续携带。
- `/updata-log-dev.md`：本文件，仅开发包携带，记录路径和实现细节。
- `/bug.md`：新增 Bug 根因知识库；后续修 Bug 必须先查。

### 自动审核与发布工具
- `/tools/check-project-rules.php`：增加规则/Skill/三份日志/docs 分类/版本双包关键字检查。
- `/tools/check-source.php`：成对注释从“只比数量”加强为“开始/结束标题必须一致”。
- `/tools/check-architecture.php`：根文件白名单增加 `updata-log-dev.md`、`bug.md`，规则文档路径同步新分类。
- `/tools/check-release-boundary.php`：正式包明确禁止开发日志和 Bug 知识库。
- `/tools/package-release.ps1`：正式包文件名统一改为 `AqTide-{version}-release.zip`。

### 版本同步
- Core / Installer / Console / API / Admin / StoreClient 的当前版本 fallback 更新到 `0.1.54`。
- Vue Admin `package.json` / lockfile、README、LICENSE 更新到 `0.1.54`。

### 验证
- PHP 语法检查。
- 项目规则与 Skill 审核。
- docs 分类/文件说明审核。
- 完整 `php tools/audit.php`。
- 同源构建 release 并执行 `tools/check-release-boundary.php`。

### Installer 欢迎页主操作微调
- `/install/static/install.css`：仅调整 `body[data-step="1"]` 内既有的 `.button--hero` 与 `.welcome-duration` 规则；主按钮使用半透明白色、玻璃模糊、轻边框和克制阴影，蓝色只保留在箭头圆形引导中；未改动安装 URL、文案或第 2~7 步流程。
- 浏览器验证：刷新本地 `http://aqtide.cc/install/` 后，计算样式确认主按钮为 `210 × 58px`、`18px` 圆角、半透明玻璃背景与 `blur(18px)`，箭头图标为 28px 圆形引导。

### Installer 欢迎标题与语言包
- `/source/i18n/zh-CN|zh-TW|en-US/install/lang_install.php`：保持 `welcome_title` 作为唯一文案来源，分别更新为更简洁的“从这里，开始你的站点”、繁中与英文等价文案。
- `/install/static/install.css`：降低欢迎标题的字号和字重，改用更舒展的行高、字距与轻文字高光；完整标题以不可见占位锁定布局，不使用光标。
- `/install/static/install.js`：恢复无光标的循环“输入 → 停留 → 退回首字 → 再输入”反馈；不会删到空白，页面隐藏时暂停推进；原始服务端标题先完整输出，减弱动态偏好或禁用 JavaScript 时保持完整文案。
- `/tests/installer-welcome-layout.php`：保留标题继续直接取语言包 Key 的检查，并锁定无光标、尺寸稳定的打字反馈。
- `/install/static/install.css`：标题字体切换到优先使用本机已安装的 `Noto Sans SC`，回退到 PingFang / 微软雅黑；降低字重、字号和负字距，消除粗重挤压的默认黑体观感。
- `/public/static/fonts/`：将原 `font/` 更名为 `fonts/`，按稳定目录 `alibaba`、`fontawesome`、`pixel-lcd-7` 分类引入本地字体；资源来自 `H:\源码\字体图标\fonts` 和项目 4762270 下载包，不依赖 Windows 已安装字体。`alibaba/` 不带项目编号，后续可直接覆盖下载包中的 CSS 与字体文件，无需改代码。
- `/public/static/css/fonts/fonts.css`：公共字体样式入口；阿里图标通过稳定的 `fonts/alibaba/alibaba.css` 暴露 `AqTide Alibaba Iconfont` 与 `.aq-iconfont`，避免与第三方页面的通用 `iconfont` 类冲突。以后直接覆盖官方 `iconfont.css` 和字体文件，适配层不变。
- `/install/template/page.php`：Installer 改为加载公共字体入口；按 Web Root 自动选择 `/static`（生产）或 `/public/static`（当前本地小皮面板目录）路径，并对字体入口单独做缓存版本控制。

### 公共静态资源与开工 Skill 规则
- `/AGENTS.md`、`/docs/rules/development.md`、`/.agent-skills/aqtide-project/SKILL.md`：固化开工顺序为“先读 AGENTS.md，再完整读 `.agent-skills/` 下全部 SKILL.md，最后读细则、Bug、源码与测试”。
- 同步明确 `/public/static/` 的职责目录：`css/` 放业务/公共样式，`js/` 放浏览器脚本，`image/` 放图片；字体包为特殊例外，`fonts/{包名}/` 保留该包 CSS 与字体文件，公共引用入口唯一为 `css/fonts/fonts.css`。顶层禁止文件平铺，资源包使用稳定子目录。
- `/tools/check-project-rules.php`：新增上述开工顺序、公共静态根目录和字体包例外检查，防止 JavaScript 混入 `fonts/` 或在 `public/static/` 根目录平铺；允许字体包 CSS 与字体文件同目录。
- `/public/static/css/fonts/fonts.css`：公共字体入口统一改为 `/static/fonts/...` Web Root 绝对路径，不再使用随目录层级增长的多层相对路径；字体包内部同目录资源仍保持简短相对引用。
- `/install/template/page.php`、`/install/static/install.css`：开始安装按钮右侧改用阿里 Iconfont `icon-aixin`，保留原圆形玻璃容器与按钮尺寸，用于本地字体图标显示测试。

### 技术债
- 历史代码中的 `admin.entry` 仍与“后台入口最终进入 Settings Platform”规则不一致，本版本只记录并禁止继续扩散，没有在纯治理版本里擅自重构运行逻辑。
- 新增 `/public/static/css/theme/theme.css`、`/public/static/js/theme/theme-boot.js`、`/public/static/js/theme/theme-mode.js`：公共主题变量、首屏同步主题恢复和 `window.AqTideTheme` 运行时 API，支持 `light` / `dark` / `system`、localStorage 持久化与 `aqtide:themechange` 事件。
- `/install/template/page.php` 在 CSS 前加载主题 boot，在欢迎页右上角加入语义化主题切换按钮，并通过三份 Installer 语言包提供夜间/日间标签；`install/include/check.php` 将主题资源纳入系统文件完整性检查。
- `/install/static/install.css` 增加主题控件定位与暗色毛玻璃适配，顶部品牌和语言入口保持原有 fixed 定位；主题过渡只在首屏初始化后启用，避免硬刷新产生变量逐项落位的闪动。
- 修复 `WELCOME-FLICKER-3`：移除主题 `data-theme-ready` 首屏状态和公共整页过渡，仅保留按钮交互过渡；字体门控只保留资源状态，不再切换整个 `.welcome-copy` 的可见性。
