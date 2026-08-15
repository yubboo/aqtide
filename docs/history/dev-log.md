<!-- 文件说明：AqTide 长期开发版本历史；用于追溯每个版本的主要工程变化。 -->
## 0.1.76 — 首页大屏全宽修复

- 首页主容器不再限制 Hero 宽度，恢复全屏大图与参考站点一致的首屏层级。
- 标题改为大屏单行优先、移动端自然换行。

## 0.1.75 — 内容门户首页

- 首页从静态落地页升级为内容门户：真实博客文章流、论坛精选主题流和大屏主题背景。
- 数据仍由 Blog / Forum Module 负责，Site App 聚合，Theme 展示，保持跨层方向清晰。

## 0.1.74 — 首页门户视觉优化

- 首页改为品牌首屏、探索入口、模块卡片和账户行动区的响应式门户布局。
- 首页文案走三语语言包，真实模块路由和主题扩展位保持不变。

## 0.1.73 — 全站彩虹滚动条

- 前台、后台和 Installer 统一使用彩虹渐变滚动条，Installer 的长内容区域恢复滚动条显示。
- 保持原有独立滚动容器、页面布局和业务流程不变。

## 0.1.72 — 认证页底部双侧链接与可配置跳转

- 认证页底部左侧站点名返回首页，右侧文案走语言包，地址走后台受控设置。
- 站内路径和 HTTP/HTTPS 链接通过统一设置平台校验，认证流程和公共头尾隔离保持不变。

## 0.1.71 — 前台认证页独立布局与背景优化

- 登录页和注册页移除公共头尾依赖，改用独立认证布局。
- 默认主题新增背景图片、遮罩和响应式认证卡片样式；登录注册业务流程不变。
- 认证与主题系统回归测试覆盖独立布局、背景资源和公共头尾隔离。

## 0.1.70 — 后台响应式三栏布局

- 后台主壳统一为顶部栏、左侧菜单、中间内容、右侧辅助栏和底部栏。
- 中等宽度下右栏下移，移动端左侧菜单保持抽屉交互；认证、安全门、API 和权限边界不变。
- 后台生产资源重新构建并同步三栏结构审核。

## 0.1.69 — 默认主题 static 资源层

- 默认主题新增 `static/images`、`static/fonts`、`static/css`、`static/js`，模板继续直接放在主题根目录功能目录。
- CSS/JS 编译源切换到主题 `static/`，编译缓存仍位于 `storage/cache/theme/`；图片和字体新增受控资源路由并支持父主题回退。
- 主题规则、架构检查、AqTpl `{theme-static ...}` 调用和主题回归测试同步完成。

## 0.1.68 — 后台安全验证过渡动画
- 安全入口在点击后显示黑色全屏验证状态，动态显示百分比和进度条，验证成功后再进入后台。
- 新增失败回退和减少动效支持；服务端安全门、CSRF、标签页凭证和返回路径逻辑保持不变。

## 0.1.67 — 默认主题根目录结构修正

- 默认主题模板直接放在 `extensions/themes/default/` 根目录，按 `common/`、`site/`、`forum/` 等能力分类，不再额外创建 `templates/` 包装层。
- Loader、模板编译命令和审核工具统一使用当前主题 → 父主题 → 默认主题的同名覆盖链；删除旧 `source/app/site/templates/` 运行 fallback。
- 父主题循环现在会明确报错；主题 CSS/JS 和模板缓存继续使用 `storage/cache/`。

## 0.1.65 — 后台安全入口与刷新稳定性

- 后台壳与安全验证页彻底分离；刷新后台时不再先显示安全验证页再跳回后台。
- 当前标签页安全凭证通过请求头传递，不再暴露在 URL 中；新标签页仍需独立验证。
- 安全验证页复用前台主题公共头尾，日间显示透明素材、夜间显示原黑色素材；两张图片共用固定占位，主题切换不改变布局。

## 0.1.64 — 安全入口浅色透明素材

- 新增 `security-entry-light.png`，浅色安全验证页使用独立透明素材；原资源保留给深色场景。
- 通过独立文件名切断旧浏览器素材缓存，避免浅色页面继续显示错误视觉背景。

## 0.1.63 — 统一用户会话与管理员入口

- 后台管理员和前台用户统一使用 `_aq_user` Session；后台或前台退出都会结束同一个用户会话。
- 前台主题统一读取 User Module 的 active 用户上下文，管理员和超级管理员显示后台入口，普通 member 不显示。
- 对旧 `_aq_admin` 会话增加一次性迁移，避免升级后产生残留登录态。

## 0.1.62 — 后台安全入口与管理员会话边界

- 安全入口只保护后台页面的进入阶段；已登录管理员的后台 API 由管理员 Session 与 Capability 负责，不再因入口凭证过期弹出验证页。
- 同标签页已有入口凭证支持服务端静默续期；新标签页和新窗口仍需独立安全验证。

## 0.1.61 — 后台安全入口会话体验

- 同一标签页退出管理员账号后保留 5 分钟安全入口信任；新标签页和新窗口继续独立验证。
- 后台 Vue 应用自动轮询安全状态，并在标签页回到前台时即时检查，凭证失效后自动回到安全入口。

## 0.1.60 — 后台入口与玻璃管理中心

- 前台管理员入口、首个超级管理员角色和全宽毛玻璃后台布局完成。

## 0.1.59 — 前后台用户认证边界

- 前台新增独立 `/user/login`、`/user/register` 和 `/user/logout`，注册服务端固定为普通 `member`。
- 后台入口仍独立为 `/aq-admin`，只有 active `administrator` / `super_administrator` 可通过后台认证；普通会员正确密码也会被拒绝。
- 默认主题游客导航不再指向后台登录，前台用户 Session 与后台管理员 Session 分开维护。
- 用户查询修复 MySQL 原生预处理重复命名参数问题。

## 0.1.58 — 后台登录前安全入口

- `/aq-admin` 先显示独立的服务端安全验证页，验证通过后才进入 `/aq-admin/login`。
- 页面访问、传统登录提交、Session API 和登录 API 共用服务端安全门；退出时清除安全状态，为后续专属 Key 校验预留统一边界。

## 0.1.58 — Installer 正式安装完成状态与后台入口

- 安装明细统一读取服务端任务状态，`8/9`、`9/9` 等已完成任务现在与数据表任务一样显示绿色完成态。
- 安装完成页的“进入后台”改用当前 `aq-admin` 入口，完成响应也会返回同一入口，避免旧 `/admin` 地址回归。

## 0.1.58 — 主题、模板与 CSS 归属规则

- 登记 `default_*.json` 主题描述文件命名：`default` 固定，`*` 可自定义，`default_aqtide.json` 为标准示例。
- 明确系统官方模板、AqTpl 基础逻辑、主题同名覆盖、父主题回退和系统模板兜底顺序。
- 明确主题 CSS 按能力目录归属主题，编译缓存使用 `storage/cache/theme/css/`，不进入 `public/static/css/` 或 Discuz 的 `data/cache/`。
- 说明 AEC 包根目录 `manifest.json` 与主题描述文件属于两种独立格式。
- 规定主题公共变量集中在 `css/common/`，后台变量走 Settings Service / 数据库并触发缓存失效重编译；Vue Admin 与前台主题样式隔离。

## 0.1.57 — Installer 时间盒子垂直位置

- 数据库信息填写步骤的底部操作区新增检测结果提醒：点击“重新测试”后显示“检测中”，综合检测安全通过显示“通过”，请求失败、字段无效或前缀冲突显示“未通过”；结果位于“更换数据库”左侧。
- 数据库字段发生修改、切换数据库类型或点击“更换数据库”时，状态回到未检测，避免旧结果造成误判；现有数据库检测请求、冲突拦截和下一步提交逻辑保持不变。
- 数据库连接结果区和底部状态胶囊保留稳定尺寸，状态切换不再通过 `display: none` 反复移除/加入布局，修复检测时页面屏闪和按钮位移。
- 数据库连接详情移入带背景模糊的 `database-test-modal`，底部“通过 / 未通过”状态按钮作为唯一查看入口，移除表单内占位大块区域。
- 桌面端欢迎页时间盒子下移 50px，底部能力盒子和运行信息线保持原有定位。
- 欢迎页主外壳调整为 `88svh`，桌面主内容盒子调整为 `top: 50px`，移动端独立覆盖保持不变。
- Installer 环境检测同步 Vue Admin `public/static/admin/` 生产资源路径，修复旧后台 CSS/JS 路径导致的必需项误报。
- 新增时间盒子定位回归断言，移动端与安装流程保持冻结。

## 0.1.56 — Installer 欢迎页底部间距

- 桌面端能力盒子 `.welcome-overview` 上移至 `top: -75px`，运行信息线保持原位，改善两者之间的垂直呼吸空间。
- 移动端、主题、字体和安装流程保持冻结，并增加定位回归断言。

## 0.1.55 — Installer 中性黑阶暗色主题

- 暗色主题公共变量改为深黑、黑色、浅黑三层中性灰阶，欢迎页背景的蓝、紫、青色渐变同步移除。
- 主题切换逻辑、白天模式、布局、字体和既有安装流程保持冻结。
- 新增暗色配色回归断言，防止旧蓝色调重新进入主题资源。

## 0.1.54 — 项目开发守则与知识库

- 建立完整 AqTide 项目 Skill 与根规则入口。
- 固定四大编程原则、成对注释、目录分类、文件粒度、双包、开发日志和 Bug 知识库。
- docs 从平铺改为分类结构，开发规则纳入 Audit。

## 0.1.53 — Installer 全屏欢迎页

- `install/template/page.php` 保持既有 Step 1 数据与多语言结构，不改安装流程；视觉重排全部由外链 `install.css` 完成。
- 欢迎页桌面布局切换为全视口 Landing：品牌/语言固定顶角，主标题与“开始安装”居中，能力介绍使用底部宽屏玻璃带。
- 采用 `body[data-step="1"]` 作用域隔离全部新样式，避免污染许可页、环境检测、数据库配置与正式安装阶段。
- 响应式在 980px/700px 两级收敛，移动端允许页面自然滚动并兼容 safe-area。

## 0.1.52 — Vue Admin 骨架与 Settings Platform

- Vue Admin 使用单一 SPA 壳，前端从服务器注入的 `data-admin-entry` 与 `data-admin-api-base` 读取实际入口，不在构建产物中硬编码后台路径。
- 后台 API 以同源 Cookie Session 为身份凭据；会话恢复、登录、退出、Dashboard 与 Settings 均保留服务端 CSRF、认证和权限校验。
- 新增受控 Settings Platform，集中维护可写字段、默认值和校验规则，首批对接站点名称、站点地址和默认语言。
- Vite 的 `publicDir` 显式关闭，防止 `public/static/admin/` 作为输出目录时递归复制 `public/`。

## 0.1.46 — 用户导航与 Vue Admin 入口复用

### 账户菜单与个人中心

- `extensions/themes/default/fragments/navigation.php`：在既有主导航内加入账户头像菜单；未登录状态复用 `admin.login`，登录后提供个人中心、已有 `admin.home` 和安全退出。
- `extensions/themes/default/views/user/index.php` 与 `public/static/css/common.css`：补齐当前用户资料展示、鼠标悬停/键盘聚焦菜单，以及移动端收敛布局；新增逻辑均有中文注释。
- `source/core/Application.php`：仅向主题公开经后台会话验证后的最小用户资料，不暴露数据库或 Session 原始内容。

### 后台权限与 Vue 协作

- 沿用 Vue Admin 的单一入口体系：默认 `/aq-admin`、`/aq-admin/settings` 和 `/aq-admin/api/*`；站点可在 `aq-config.php` 使用 `admin.entry` 覆盖为合法单段路径，不增设平行后台入口或重复的会话接口。
- `modules/user/src/UserService.php` 与 `source/app/admin/AdminAccess.php`：`super_administrator`、`administrator` 同样具备现阶段已冻结的后台能力；服务端 API 仍逐请求授权，前台菜单不承担权限判断。

### 发布与回归

- 产品、默认主题、用户模块、公共资源、Installer fallback 与相关 Smoke 断言统一升级到 `0.1.46`，用于刷新生产模板与静态资源缓存。
- `tests/admin-auth.php` 增加管理员导航入口和超级管理员授权覆盖；Vue Admin 骨架完成后再执行其完整 SPA 路由回归。

## 0.1.45 — Installer 语言变量显式化

- 对照 Discuz `source/i18n/*/install/lang_install.php` 与 `install/index.php`：语言文件本身显式定义语言数组变量，入口直接 require。
- `source/i18n/{zh-CN,zh-TW,en-US}/install/lang_install.php` 定义 `$clang`；`lang_check.php` 定义 `$checklang`；`lang_database.php` 定义 `$dblang`。三个文件同时 `return` 同一数组，仅用于兼容 AqTide Core i18n 与现有一致性审核。
- `install/index.php`：Locale 白名单校验后一次加载三类语言变量；数据库测试、许可校验、正式安装事件文案直接读取相应数组。
- `install/template/page.php`：删除模板内部语言加载调用，只读取入口已经提供的变量。
- `install/include/install.php`：删除 `aq_install_language()` / `aq_install_text()`；安装步骤函数直接接收 `$clang`。
- 回归边界：不修改 0.1.44 已验收的顶部动态进度、F5 刷新稳定实现、协议倒计时绝对定位、数据库 / Redis 反馈与最终逐表安装事务。

# AqTide 开发者版本记录

## 开发规则基线更新 — 2026-08-12（0.1.44 产品版本不变）

- 将 0.1.44 已验收 Installer 顶部阶段进度正式写入冻结基线：普通步骤仅顶部一条阶段进度，正式安装事务页才保留独立真实事务进度；顶部首屏采用 `data-progress + install.css`，粒子流/扫光/Thumb 呼吸保留，硬刷新禁止 JS 二次改写真实位置。
- 新增“修 Bug 不能删功能”和“允许改动项 / 冻结项”硬规则：小需求先锁修改范围，遇到回归先定位根因，禁止用关闭动画、删除交互、换一套实现或补丁叠补丁代替修复。
- 新增官方界面“CSS / JS 必须外链”硬规则：模板禁止 `<style>`、`style=`、无 `src` 的业务 `<script>` 和 HTML 事件属性；服务端已知首屏状态使用 class / `data-*` 交给外部 CSS/JS。
- 新增第三方 i18n 生命周期规则：核心语言留在 `source/i18n/`；插件/主题语言包放各自 `extensions/.../i18n/{locale}/`，未来由 Core I18n 统一加载、命名空间隔离与 fallback，扩展不得污染核心语言目录。
- `tools/check-architecture.php` 增加官方模板内联资源静态检查，防止后续再次把 CSS/JS 写回模板。
- 本次只更新开发规范与开发审核工具，不修改任何运行时代码、Installer UI、CSS/JS、数据库或正式包内容，因此产品版本继续保持 `0.1.44`。

## 开发规则基线更新（不改变产品版本）

- 新增 `docs/rules/development.md`，冻结 AqTide 正式模块开发的目录自治、功能聚合、文件粒度、同前缀伴随命名、静态资源归口、中文文件头、关联路径和重复实现规则。
- `docs/rules/ai.md`、`docs/rules/code.md`、`docs/rules/review.md`、`docs/arch/overview.md` 同步引用新的项目级硬规则。
- 新增 `tools/check-architecture.php`，检查顶级目录白名单、官方 Static 归口、Admin 正式开发区职责/关联注释及关联路径，并对疑似小文件爆炸给出提醒。
- `tools/audit.php` 新增“架构与目录边界”审核项。
- 先把即将进入正式开发的 `source/app/admin/`、`public/static/css/admin*.css`、`public/static/js/admin*.js` 纳入严格文件头审核；后续各 Module 进入正式开发时按同一规则逐步纳入。
- 本次仅更新开发规范与审核门槛，不改变 AqTide 产品版本；下一项真实后台功能仍从 `0.1.30` 开始。



## 0.1.44 — 顶部进度严格 CSP 首屏稳定修复

- 根因确认：`install/include/install.php` 的 Installer CSP 为 `style-src 'self'`，0.1.43 却在 `install/template/page.php` 用内联 `style="--aq-install-progress: ..."` 提供首屏进度；真实浏览器按 CSP 忽略该属性，CSS fallback 回到 0%，因此 F5 后进度填充消失、Thumb 落到最左侧。
- `install/template/page.php`：删除顶部进度内联 `style`，只保留服务端真实 `data-progress`。
- `install/static/install.css`：新增 CSP 安全的 `data-progress` → `--aq-install-progress` 外部样式映射，覆盖许可、环境检测、数据库、站点、复核和正式安装顶部阶段所用的全部整数值；第一帧无需 JS 即落在目标位置。
- `install/static/install-boot.js` / `install.css`：撤销 0.1.43 新增的墙上时钟相位变量和负 `animation-delay`；顶部粒子、扫光、手柄呼吸保持 0.1.34 原有实现。
- `install/static/install.js`：继续保留硬刷新不写几何变量、Fetch 向前切换才补间的单一职责。
- `tests/installer-connection-feedback.php`、`tests/installer-security-performance.php`、`tools/check-ui.php`：回归门槛改为“禁止内联首屏进度 + 必须有外部 CSS 映射 + 顶部已验收动态必须存在”。

## 0.1.43 — 顶部动态效果恢复与硬刷新位置稳定

- 回归基线确认：顶部统一阶段轨道的粒子流、扫光、手柄呼吸属于已验收视觉功能；刷新稳定只能修“真实进度位置重播”，不得删除装饰动态。
- `install/static/install.css`：恢复 `aq-particle-stream-near / mid`、`aq-progress-shine`、`aq-progress-breathe`；增加四个动画相位变量，保持刷新前后装饰运动相位连续。
- `install/template/page.php`：继续首屏直接输出 `--aq-install-progress`；`install-boot.js` 在 CSS 前根据 `Date.now()` 生成四组负 animation-delay，避免 F5 后每次从 0% keyframe 重启。
- `install/static/install.js`：硬刷新初始化分支只同步 ARIA / data / 状态文字，不再调用 `style.setProperty('--aq-install-progress', ...)`；只有 Fetch 无感步骤向前切换才允许进度位置补间。
- `tests/installer-connection-feedback.php`、`installer-security-performance.php`、`tools/check-ui.php`：审核规则从“禁止顶部动画”修正为“保留顶部动画 + 相位稳定 + 首屏位置禁止 JS 二次写入”。

## 0.1.42 — Discuz 风格 Installer i18n 与顶部刷新静态化

- `Discuz_X5.0_20260710/upload/install/index.php` 与 `install/include/install_function.php` 对照确认：Discuz 安装器一次载入 `lang_install.php` 的扁平 `$lang` 数组，模板/流程直接 `$lang['key']`，仅动态场景使用很薄的 `lang()` 查询函数。
- `source/i18n/{zh-CN,zh-TW,en-US}/install/lang_*.php`：Installer 三套语言文件改为单层扁平 Key，但继续遵守 AqTide 全局 i18n “语言文件 return 纯数组”规范，不复制 Discuz 的全局变量副作用。
- `install/template/page.php`：一次加载 `$clang / $checklang / $dblang` 后直接索引；JavaScript Runtime 继续通过 JSON 上下文编码，动态用户/数据库值继续显式转义。
- `install/include/install.php`：删除 `aq_install_language_view()`；`aq_install_language()` 负责单请求缓存，`aq_install_text()` 收敛为后端/动态 Key 的薄查询器。
- `install/static/install.css`：`.license-toolbar` 改为绝对定位到正文右侧，协议正文不再被 40px 圆圈占用一列；顶部阶段进度取消持续粒子、扫光、呼吸动画。
- `install/static/install.js`：最终安装事务只驱动 `.transaction-progress`，不再把 1%-100% 事务百分比映射回顶部阶段轨道。
- `tests/installer-license.php`、`tests/installer-security-performance.php`、`tools/check-ui.php`：新增扁平 Installer i18n、倒计时绝对定位与硬刷新静态轨道回归门槛。

## 0.1.41 — Installer 圆形阅读状态与 PHP 模板语言变量简化

- `install/template/page.php`：许可正文与右侧倒计时改为同一 Grid 行；倒计时正文只显示数字，完成后仅显示勾选；普通 HTML 语言输出统一改为 `$clang / $checklang / $dblang` 点分 Key。
- `install/include/install.php`：新增 `aq_install_language()` 单请求语言包缓存与 `aq_install_language_view()` HTML 安全扁平语言变量；保留 `aq_install_text()` 供后端逻辑、JSON 与占位符等原始上下文使用。
- `install/static/install.css`：倒计时由长胶囊改为固定圆形，正文与状态同行；移动端缩为 36px，不增加独立工具栏高度。
- `install/static/install.js`：倒计时每秒只更新圆内数字与 aria-label；完成后清空数字、切换 `is-ready` 勾选状态，不触发顶部进度或布局位移。
- `docs/rules/development.md`、`CODE-STANDARD.md`、`CODE-REVIEW.md`：固定 Installer PHP 模板语言变量与输出上下文规则；明确 `<?= ... ?>` 是允许的标准 echo 简写，不等同于 `short_open_tag`。
- `tests/installer-license.php`：增加圆形倒计时、正文同行、视图语言变量以及禁止恢复复杂语言输出链的回归检查。

## 0.1.40 — Installer 协议页结构与 i18n 收口

- `install/template/page.php`：协议正文改从 `source/i18n/{locale}/install/lang_install.php -> license.document` 读取并替换 `{version}`；删除旧 `.license-status` 整行盒，新增右上角 `.license-toolbar + .license-countdown`；顶部品牌增加 `header.wizard_badge`。
- `install/static/install.css`：删除 `.license-status*` 全套样式，新增固定宽度倒计时/已阅读胶囊与 `brand__wizard`；状态切换仅改变颜色和图标，不使用 translate/scale，不引入刷新位移。
- `install/static/install.js`：许可倒计时只更新 `#license-countdown-text`，使用语言包 `license.countdown` 的 `{seconds}` 占位；删除旧 status title/hint DOM 写入和相关中文 fallback。
- `source/i18n/{zh-CN,zh-TW,en-US}/install/lang_install.php`：新增 `header.*`、`license.countdown`、`license.error_*`、`license.document`；三语言文件结构保持一致。
- `install/include/install.php` / `install/index.php`：许可显式确认的两类服务器错误改为由调用方传入当前 locale 的语言文本，安全校验逻辑本身不变。
- `docs/rules/ai.md`、`docs/rules/development.md`、`docs/rules/review.md`、`tools/check-architecture.php`：锁定 Installer i18n 只能使用 `source/i18n/{locale}/install/`，禁止新建 `install/languages/` 等第二套目录。
- `tests/installer-license.php`、`installer-progress.php`、`installer-smoke.php`、`installer-security-performance.php` 与 `tools/check-ui.php`：同步回归门槛，确保许可正文不再由根 LICENSE 直接驱动页面、旧状态盒不会回归、倒计时仍与顶部阶段轨道解耦。


## 0.1.39 — Installer 最外层视口留白收口

- `install/static/install.css`：只在统一桌面媒体查询中调整 `.install-app` 与 `.install-shell`；常规桌面上下各约 50px，短屏约 24px。
- 内部 `.install-content` 仍保持 0.1.38 的 `40px 30px 44px`，没有把“外层视口留白”和“主内容内边距”混成第二套规则。
- 顶部统一阶段进度、正式安装事务进度、逐表事件、固定底栏、密码显隐、数据库/Redis 错误映射均未改动。
- `tests/installer-unified-stage.php`：把桌面外壳高度基线锁为 `calc(100svh - 100px)`，并检查 `padding-block: 50px`；短屏锁为 `calc(100svh - 48px)` / `24px`。

## 0.1.38 — Installer 稳定基线回退、单进度原则与刷新稳定

- 以 0.1.34 Installer 作为交互基线重新整理后续改动，只保留 0.1.35 已验收的正式安装逐表动态进度与常驻密码显隐，以及数据库/Redis 字段级连接反馈。
- `install/template/page.php`：删除环境检测页 `check-scan-progress`；顶部统一进度直接输出 `--aq-install-progress` 首屏变量，并让数据库步骤服务端值与前端 48/52 状态一致。
- `install/static/install.css`：删除 `check-scan-progress` 全部样式；默认 `.stage` 不再在硬刷新时位移，动画只绑定 `[data-installer-root].is-entering .stage`；统一桌面内容外边距调整为 `40px 30px 44px`。
- `install/static/install.js`：删除环境检测第二进度初始化；保留 0.1.35 正式安装真实事件回放；数据库/Redis 继续使用自定义字段级验证，不调用 `reportValidity()`。
- `install/include/database.php` / `install/index.php`：连接失败按数据库账号密码、库名、主机端口、Redis 密码/库编号等真实错误分类返回字段映射。
- `tools/check-ui.php` / `tests/installer-connection-feedback.php`：新增“普通步骤只能有顶部统一进度、正式安装才允许独立事务进度”的回归门槛，并锁定首屏进度与上下留白。
- `docs/rules/ai.md`、`docs/rules/development.md`、`docs/rules/review.md`：继续执行稳定功能冻结、单一主实现、禁止补丁叠补丁和回归必须测试的硬规则。


## 0.1.35 — Installer 单表真实进度与密码显隐稳定化

- `source/core/database/Migration.php`：新增可选单表回调。只有 PDO 成功执行 Schema 且数据库元数据前后差异确认出现新表后，才发送单表成功事件；普通运行路径未启用该回调时不增加逐语句元数据查询。
- `install/include/database.php`：首次安装与恢复迁移统一把真实 `table_created` 事件传给 Installer，并附带 Migration 序号、Migration 总数、当前 Migration 内单表序号与版本范围。
- `install/index.php`：正式安装活动记录增加单调 `sequence`、`status` 与单表 `table` 字段；表创建进度在 50%-80% Migration 区间内按真实完成节点推进，活动缓存上限提升以保留完整建表过程。
- `install/static/install.js`：安装明细由“每次轮询整批 replaceChildren”改为按 `sequence` 去重、排队和逐条显现；完成状态必须等待真实活动队列回放结束后才能切到完成页。
- `install/template/page.php` / `install/static/install.css`：进度条增加跟随 Thumb 的单表成功浮标与成功脉冲；活动列表支持完整事件、隐藏滚动条和自动跟随最新项。
- 管理员密码显隐改为两个字段共享唯一 `data-password-toggle` 事件委托；CSS 隐藏 Edge `::-ms-reveal`，自定义小眼睛保持常驻，解决原生控件首次点击后消失的问题。
- `tests/installer-transaction-progress.php`、`tests/installer-ux-polish.php`、`tools/check-ui.php`：新增真实单表事件、顺序回放、完成等待与唯一常驻密码按钮检查。


## 0.1.34 — Installer 既有数据库恢复、重装与部署边界收口

- `install/include/database.php`：新增既有安装签名识别、保留数据恢复/迁移、明确确认后的同前缀清理；恢复必须验证 `settings + migrations + installed_version + installation_id`，并禁止版本降级。
- `install/include/install.php`：新增 `fresh / recover / reinstall` 三种数据库处理 Session 状态；恢复模式复用现有站点信息，不要求重新创建管理员。
- `install/index.php`：数据库探测只返回紧凑摘要和既有安装元信息；最终事务在写入前重新探测数据库，并核对用户确认时记录的 `installation_id`，防止确认后切换目标库。
- `source/core/database/Migration.php`：Migration 回调增加本次真实创建的数据表列表，Installer 可以展示具体建表任务而不是只有一条总进度条。
- `install/template/page.php` / `install/static/install.js` / `install/static/install.css`：数据库冲突提示本地化并去除长表名串；已识别站点提供“升级 / 恢复”与受保护的“重新安装”；正式安装页增加最近任务明细与真实表名。
- `tools/build-release.php` / `tools/check-release-boundary.php` / `tools/check-architecture.php`：移除根目录 `nginx.htaccess` 的发布与架构要求，正式包反向禁止该文件；`public/.htaccess` 继续作为 Apache 唯一 rewrite 文件。
- `README.md`：明确 1Panel / Nginx / OpenResty 推荐 Web Root 为 `/public`，伪静态为 `try_files $uri $uri/ /index.php?$query_string;`。
- `tests/installer-workflow.php`：增加三种数据库模式、AqTide 身份签名、未知数据保护、安装任务明细与禁止长表名串回归。


## 0.1.33 — Installer OpenResty 动作路由双路径兜底

- `public/index.php` 新增 Installer 物理 front-controller 白名单桥接：仅接受 `__aq_install=setup|progress|cleanup`，内部重新映射到既有 `/install/*` 规范动作。
- `install/index.php` 支持由 public front controller 传入内部规范路由，确保桥接 POST 最终仍通过 `/install/setup` 安全边界检查，不放宽直接物理入口。
- `install/static/install.js` 新增统一 `fetchInstallerAction()`；规范路由只有明确 404/405 时才退回 `/index.php`，成功后记住同类桥接状态。
- 正式安装 POST、私有进度轮询与安装后 cleanup 全部复用同一双路径能力，不建立三套重复 Fetch 实现。
- `install/template/page.php` 只增加三个 runtime 桥接 URL，不携带事务令牌或敏感数据。
- `tests/installer-nginx-routing.php` 与 `tests/installer-routing.php` 增加 bridge 白名单、setup/progress 行为和硬锁回归。


## 0.1.32 — Installer 密码区重复能力与移动端视觉收口

- `install/template/page.php`：数据库、Redis、管理员密码与重复密码全部移除自定义“显示/隐藏”按钮，继续使用标准 `type="password"`，避免和浏览器原生密码显隐控件叠加。
- `install/static/install.js`：删除整段密码显隐事件委托及 `showPassword / hidePassword` 运行时依赖；密码强度与二次确认仍复用原有一套输入监听。
- `install/static/install.css`：删除 `.input-action` 全套死样式；密码强度四档颜色合并到唯一规则区，取消后续同名覆盖；强度反馈改为单行紧凑布局，显隐槽从 66/70px 收紧为 18px。
- 三套 Installer i18n 删除已经不再使用的 `show_password / hide_password` 文案，避免死配置继续维护。
- `tests/installer-ux-polish.php` 增加密码显隐唯一实现审核，禁止后续重新出现 `data-toggle-password`、`input-action` 或对应第二套 JS。
- 本次继续保持管理员二次密码、服务器独立一致性校验、密码强度四档颜色与真实安装进度逻辑不变。


## 0.1.31 — Installer 管理员账号与真实进度体验收口

- `install/template/page.php`：管理员用户名最小长度改为 1；新增二次密码确认、密码强度固定显隐槽与正式安装“百分比 → 进度条 → 安装提示”居中结构。
- `install/include/database.php`：站点参数校验支持 1-64 个 Unicode 用户名；参考 Discuz 用户名边界拒绝控制字符及 `% , * " < > & '`；保存站点步骤必须验证二次密码。
- `install/static/install.js`：密码强度空值时隐藏；二次密码实时匹配；正式安装增加基于 `requestAnimationFrame` 的真实节点区间补间，速度随整体进度由慢到快，显示值永远不超过服务器目标。
- `install/static/install.css`：密码强度四档颜色改为红 → 橙红 → 浅蓝 → 粉蓝；固定槽避免显隐布局跳动；正式安装百分比与提示居中并补齐手机响应式。
- 三套 Installer i18n 同步新增确认密码、用户名提示、匹配状态和安装提示文本。
- 更新 `tests/installer-ux-polish.php`、`tests/installer-transaction-progress.php`、`tests/installer-workflow.php` 与 `tools/check-ui.php`，防止后续回退。

## 0.1.30 — 后台认证与管理中心基础

- Admin 正式从占位入口升级为管理员登录 / 退出 / Dashboard。
- 新增 `source/app/admin/AdminAuth.php` 与 `Dashboard.php`，删除未承载真实能力的空 `routes.php`。
- User Module 统一提供用户查询、密码校验、管理员身份判断与密码哈希升级。
- Core Session 接管 Cookie 安全参数；CSRF 复用统一 Session，并支持登录/退出后 Token 轮换。
- Core Cache 新增原子递增能力，RateLimiter 从进程内计数升级为跨 FPM Worker 的共享缓存计数。
- 后台响应默认 no-store、DENY frame、nosniff、same-origin referrer 与严格 self CSP。
- AqTpl 修复条件表达式合法变量误判问题，并新增后台认证回归测试。

## 0.1.29 — OpenResty 安装动作无扩展名路由

- 根因：Web Root 指向 `public/` 时，常见 Nginx/OpenResty PHP 正则 location 会优先匹配 `/install/*.php`，绕过 `location /` 的 front-controller `try_files`，从而尝试执行不存在的 `public/install/*.php`。
- 公开 Installer 动作 URL 改为 `/install/setup`、`/install/progress`、`/install/cleanup`；`public/index.php` 再安全分流到根目录 Installer 物理实现。
- 保留旧 `.php` URL 到无扩展名 URL 的 308 兼容逻辑（仅在请求已经进入 front controller 时生效）。
- 安装前端增加非 JSON / 非 2xx 响应诊断，显示 HTTP 状态和服务器文本摘要。

## 0.1.28 — Installer 正式安装改为 Session 解锁 + 私有轮询进度

- `install/index.php`：移除正式安装对 NDJSON 流式响应的依赖；最终 POST 在读取并验证 Session 状态后主动 `session_write_close()`，重任务期间由独立进度文件上报真实节点。
- `install/include/install.php`：新增事务令牌、私有进度目录、原子写入/读取/过期清理 helper；事务令牌为 24 字节随机值并与当前 Installer Session 绑定。
- `install/progress.php`：新增只读进度查询入口；必须同时持有当前 Installer Session 与 `X-AqTide-Install-Transaction` 请求头，进度令牌不进入 URL/History/访问日志。
- `public/index.php`：在已安装硬锁之前增加 `/install/progress.php` 单一只读分流，使 `aq-config.php` 于 98% 激活后浏览器仍能读取最终 100% 完成态。
- `install/static/install.js`：正式安装改为“主 POST + 600ms 独立轮询”；主连接断开时继续读取服务器进度，不因 OpenResty/FastCGI 缓冲或断流立即误判失败。
- 正式安装重任务启用 `ignore_user_abort(true)` 与 300 秒前端看门狗；PHP 致命错误通过 shutdown handler 写入失败态，避免 UI 永久停在 1%。
- `aq_install_mark_completed()` 短时间保留当前事务令牌，使完成页轮询与一次性 install 清理仍可完成；数据库/Redis/管理员密码仍在完成时立即擦除。
- `tests/installer-transaction-progress.php` 改为检查私有轮询协议、Session 解锁、事务令牌不进 URL、致命错误兜底和真实任务回调；明确禁止重新依赖 `ReadableStream` / NDJSON。

## 0.1.27 — Installer 正式安装真实 1%–100% 事务进度

- `install/index.php`：最终安装事务新增 NDJSON 实时任务事件；百分比严格绑定全局安装锁、许可/环境复核、数据库复验、临时配置准备、Migration、站点设置、管理员、安装锁、配置激活等真实节点。
- `install/include/install.php`：新增 `aq_install_wants_progress_stream()` / `aq_install_progress_stream_start()` / `aq_install_progress_event()`；响应使用 `application/x-ndjson`、`no-store` 与 `X-Accel-Buffering: no`。
- `install/include/database.php`：`aq_install_database_initialize()` 增加可选进度回调，数据库连接、Redis 复验、表前缀冲突、Migration、设置与管理员创建均可向 Installer 报告真实任务节点。
- `source/core/database/Migration.php`：`migrate()` 增加向后兼容的可选回调，Core 与 Module Schema 每完成一个迁移单元即报告当前/总数；普通运行与升级调用无需修改。
- `install/static/install.js`：最终安装 Fetch 改为流式消费 `ReadableStream`；只接受服务端单调递增百分比，实时更新进度文案与 `aria-valuenow`，并增加 190 秒看门狗和响应提前结束保护。
- `install/static/install.css`：正式事务轨道不再一开始满宽；Fill 宽度与 Thumb 位置由 `--aq-transaction-progress` 控制，从左向右真实填充，旁边固定显示 `1%–100%`。
- 正式安装保持当前 Installer Session 生命周期贯穿事务，避免开始流式输出后再次启动 Session 造成 headers-sent 风险；跨浏览器并发仍由全局 `flock` 安装执行锁处理。
- 三套 Installer i18n 新增真实安装节点状态文本，并把“无假百分比”说明更新为“仅真实任务完成后推进，服务器成功前绝不到 100%”。
- 新增 `tests/installer-transaction-progress.php` 并加入 `tools/audit.php`；同步更新原阶段轨道测试。

## 0.1.26 — Installer 标准步骤统一可视舞台

- `install/static/install.css`：将 0.1.25 只针对 `.install-shell--step-3` 的 1340×960 桌面舞台上移为所有 `.install-shell` 的统一规则。
- 许可、环境检测、数据库、站点/管理员、复核、安装中与完成页统一使用 `width: min(100%, 1080px)` 内容舞台，`.stage-heading` 最大宽度扩至 920px。
- 所有标准步骤统一使用 `22px 30px 24px` 内容区内边距；短屏桌面统一通过 `100svh` 收缩，不允许独立步骤用固定 `min-height` 撑出视口。
- 环境检测只保留卡片间距、错误提示和摘要等信息密度差异，不再拥有独立外壳宽高。
- 新增 `tests/installer-unified-stage.php`；更新 `tests/installer-environment-layout.php`，明确禁止 `.install-shell--step-3` 再声明独立宽高。
- 产品、Installer、默认主题、公共 JS、CLI/API fallback 与 Smoke Test 统一升级到 `0.1.26`。

## 0.1.25 — Installer 环境检测舞台与错误反馈布局收口

- `install/template/page.php`：Installer 外壳增加 `install-shell--step-{n}` 步骤类；Step 3 桌面端错误 Notice 改为底栏 `environment-action-alert`，紧邻“重新检测”，移动端保留内容区 Notice 作为可访问降级。
- `install/static/install.css`：Step 3 独立扩大桌面外壳至 `min(1340px, 100vw - 28px)` / `min(960px, 100svh - 28px)`，`.stage--checks` 最大宽度扩至 1080px；短屏继续按视口安全收缩。
- 环境检测三项汇总状态从主内容区移动到顶部 `install-progress` 轨道下方，使用居中三列紧凑卡片；检测详情页不再重复占用同一摘要高度。
- 原生语言 `select` 替换为 Progressive Enhancement 友好的 `details + link` 玻璃菜单，无 JS 时仍可切换语言；触控设备禁用菜单实时 Blur。
- 管理员密码最小长度从 10 调整为 8 字符、最大 128 字符；前端加入实时强度条，按长度、大小写、数字和特殊字符评估“弱 / 一般 / 强 / 很强”，服务端仍独立执行长度硬校验。
- 环境检测摘要、扫描进度、分类 Grid 保持现有可读字号，只减少不必要的垂直空耗，避免通过缩小文字换取“一屏显示”。
- 新增/扩展 `tests/installer-environment-layout.php` 与 `tests/installer-ux-polish.php`，检查 Step 3 舞台、底栏错误提示、顶部摘要位置、语言菜单和管理员密码强度边界。
- 产品、Installer、默认主题、公共 JS、CLI/API fallback 与 Smoke Test 统一升级到 `0.1.25`。

## 0.1.24 — Installer 分步安装事务、复核确认与安全性能收口

- `install/include/install.php`：安装步骤扩展为 1–7；数据库、站点/管理员、复核、正式安装分别拥有独立服务器状态。敏感密码存入 `_aq_install_secret`，成功后 `aq_install_mark_completed()` 立即擦除敏感 Session，仅保留一次性清理所需最小状态。
- `install/include/install.php`：修复通用 `aq_install_remember()` 在站点表单缺少 `redis_enabled` 时误清空 Redis 状态的问题；Checkbox 缺省语义只在 `aq_install_remember_database()` 处理。
- `install/include/database.php`：新增 `aq_install_site_payload()`，在任何数据库写入前先完成站点 URL、管理员用户名/邮箱/密码的服务端验证。
- `install/index.php`：新增 `save_database`、`save_site`、`confirm_install` 分步动作；正式 `install` 只允许从 `/install/setup-config.php` 进入，并要求许可、环境、数据库状态、站点状态、复核确认和全局执行锁全部成立。
- `install/setup-config.php`：GET 只回到安装信息复核页，最终 POST 进入第 7 阶段；入口再次执行 `aq-config.php + install.lock` 硬锁和同源检查。
- `install/template/page.php`：数据库连接字段改为单列行式布局；站点与管理员独立下一步；新增不回显密码的复核页、二次确认 Modal、正式安装事务页与完成页三按钮。
- `install/static/install.js`：许可倒计时完全停止驱动顶部阶段轨道；数据库测试与字段修改不再产生无意义轨道重算。新增二次确认焦点控制/Tab 陷阱、正式安装 Fetch 事务、完成态切换与受保护的 Installer 自删除动作。
- `install/static/install.css`：新增单列 Field List、Review Card、单层模糊确认弹窗和蓝→深蓝→粉蓝粒子事务轨道；触控/后台标签页/Reduced Motion 均有性能降级。
- `install/cleanup.php`：新增单一用途安装后自删除入口，只允许当前完成 Session 通过 POST + CSRF + 同源 + installation_id 对齐删除物理 `install/`，不具备修改配置、数据库或重新安装能力。
- `public/index.php`：已安装状态下仅为 `/install/cleanup.php` 保留受保护的单一清理分流，其余 `/install/*` 继续硬锁退出；清理接口要求配置和 install.lock 同时存在。
- Installer 浏览器安全层继续启用 CSP、Frame Deny、no-referrer、SameSite Strict/HttpOnly Cookie、请求体限制、同源校验、速率限制、全局安装执行锁和 no-clobber 文件发布。
- 新增/更新 `tests/installer-security-performance.php`、`tests/installer-workflow.php`、`tests/installer-cleanup.php`、`tests/installer-progress.php`、`tests/installer-routing.php` 与 `tools/check-ui.php`。
- 新增 `docs/arch/perf-sec-0.1.24.md`、`docs/history/ui/0.1.24.md`、`docs/history/audit/0.1.24.md`。

## 0.1.22 — Installer Flex/Grid 移动响应式统一

- `install/static/install.css`：`welcome-shell` 从桌面 Grid 改为 Flex 主布局，`.welcome-copy` / `.welcome-overview` 使用弹性比例，`.welcome-runtime` 作为 `flex-basis: 100%` Footer。
- 清理早期 `@media (max-width: 980px/700px)` 与 0.1.9 移动稳定段里重复的欢迎页尺寸/间距声明，避免同一选择器由多套移动规则竞争。
- `<=980px` 与 `.is-touch-device` 都强制欢迎页纵向单列；真实触控设备开启“桌面版网站”时不再落回桌面双栏。
- `.welcome-capabilities` 使用 `repeat(auto-fit, minmax(...))` Grid；窄屏环境检测、数据库卡、表单 Grid 统一收敛为单列。
- 新增 `tests/installer-responsive.php`，并扩展 `tools/check-ui.php`，阻止欢迎页重新依赖 Grid 列宽、遗漏触控单列或卡片 Grid。
- 产品、Installer、默认主题、公共 JS、CLI/API fallback 与测试断言统一升级到 `0.1.22`。

## 0.1.21 — Installer 单一轨道指示、单向动画与许可区填充

- `install/template/page.php`：删除 `install-progress__milestones` 三枚阶段圆点；顶部轨道只保留渐变 Fill + 单一 Thumb + “阶段/状态”文字，避免同一轨道出现两个当前位置视觉。
- `install/static/install.js`：`initInstallProgress()` 与 `refreshInstallProgress()` 增加 forward-only 判断；只有 `target > current` 才进入 `is-advancing`，完成度回落直接静态更新。
- 许可解锁流程删除 `syncLicenseConfirmation()` 后的重复 `refreshInstallProgress(true)`，同一状态变化只触发一次轨道同步。
- `install/static/install.css`：`.stage--license` 改为占满内容区的纵向 Flex，`.license-document` 使用 `flex: 1` + 最小阅读高度自动填充剩余空间。
- `tests/installer-progress.php` / `tools/check-ui.php`：新增禁止里程碑圆点、禁止反向补间、许可正文必须填充内容区的回归检查。
- 产品、Installer、默认主题、公共 JS、CLI/API fallback 与测试断言统一升级到 `0.1.21`。

## 0.1.20 — Installer 真实阶段轨道与刷新静态落位

- `install/template/page.php`：移除固定 `$installProgressMap = [8,24,52,78]`，服务器根据许可阅读时间、环境必须项通过比例和站点配置阶段输出初始真实位置。
- 顶部进度元信息不再显示百分比，改成 `阶段 x/3 + 当前真实状态`；轨道增加三个里程碑节点，保留粒子/渐变但不再用死百分比表达安装程度。
- `install/static/install.js`：首次页面启动 `animateProgress=false`，整页刷新直接落在当前状态；仅 Fetch/DOMParser 无感步骤切换会从旧状态平滑推进到新状态。
- 许可阶段倒计时、滚动完成与显式勾选会实时更新轨道；数据库配置阶段根据必填字段有效性和数据库真实测试成功状态动态更新，修改数据库参数会立即使连接验证状态失效。
- 许可页删除重复的 `stage-heading` 和 `license-tip`，阅读规则统一进入根目录 `LICENSE`，页面只保留阅读状态、协议正文和显式确认控件。
- 三套 Installer i18n 同步新增阶段状态文本；新增 `tests/installer-progress.php` 与 UI 回归规则，防止重新引入固定 24/52/78 和刷新重播。
- 产品、Installer、默认主题、公共 JS、CLI/API fallback 与测试断言统一升级到 `0.1.20`。

## 0.1.19 — Installer 许可显式勾选与服务端双校验

- `install/template/page.php`：许可步骤固定底栏在“同意并继续”左侧新增 `agreement_confirm` Checkbox；阅读未完成时 Checkbox 禁用，阅读完成后才允许交互。
- `install/static/install.js`：新增 `syncLicenseConfirmation()`；阅读门槛不再直接启用按钮，只有 `licenseReady && licenseCheckbox.checked` 才启用“同意并继续”。
- `install/include/install.php`：`aq_install_accept_license()` 改为服务端硬校验入口，同时验证阅读门槛与严格字符串 `agreement_confirm=1`，拒绝仅靠前端修改状态绕过。
- `install/index.php`：许可接受 POST 不再自行拼装判断，统一调用服务端硬校验函数。
- `source/i18n/*/install/lang_install.php`：简中、繁中、英文同步新增显式确认、阅读完成待勾选、已确认可继续文案。
- `LICENSE`：安装确认章节改为三段式“阅读完成 → 主动勾选 → 点击同意并继续”，避免阅读计时与许可接受语义混淆。
- `tests/installer-smoke.php` / `tools/check-ui.php`：新增未勾选必须拒绝、Checkbox 必须绑定许可表单、前端必须存在第二道门槛的回归检查。
- 产品、Installer、默认主题、公共 JS、CLI/API fallback 与测试断言统一升级到 `0.1.19`。

## 0.1.18 — Installer 完整许可正文与协议完整性审核

- `LICENSE`：从两行开发占位说明扩展为完整的开发验证阶段安装许可与使用说明；参考成熟社区软件的章节覆盖思路，但正文为 AqTide 自有表述，不复制第三方协议。
- 协议明确当前 0.1.x 不是最终商业授权，不提前写死收费、品牌保留、商业再发布等尚未冻结条款；后续正式授权以对应版本随附文件为准。
- 新增站点数据与运营责任、安装/升级安全、数据库迁移、AqTideEC/第三方扩展、隐私与外部服务、供应链安全、有限担保、版本升级及安装确认章节。
- 明确许可阅读门槛和许可接受分离：滚动到底/等待 10 秒只能开放确认按钮，必须主动点击“同意并继续”才写入 Session 接受状态。
- `tests/installer-smoke.php`：增加许可正文最低长度、关键章节和“阅读不等于自动同意”断言，防止 LICENSE 回退为占位文本。
- 产品、Installer、默认主题、公共 JS、CLI/API fallback 与测试断言统一升级到 `0.1.18`。

## 0.1.17 — Installer 配置隔离与重复安装硬锁

- 删除 0.1.16 的安装完成 Session Token 特例；安装成功后不再访问 `step=5`，直接使用 `303 → /`。
- 新增 `install/include/state.php`：统一识别 `aq-config.php`、`storage/private/install.lock` 与恢复状态。
- 新增 `install/setup-config.php`：最终安装 POST 只允许通过独立配置入口；该入口先检查一次配置/安装锁，`install/index.php` 再检查一次，避免直接 POST 绕过。
- `public/index.php`：`aq-config.php` 存在时整个 `/install/` 命名空间无条件返回首页；`install.lock` 存在但配置丢失时返回恢复错误，不再自动开放安装器。
- 最终安装事务生成一个 `installation_id`，同时写入 `aq-config.php`、`install.lock` 和数据库 `settings`；配置激活前验证锁文件与临时配置 ID 一致。
- `install.lock` 在数据库初始化后先原子激活，再激活 `aq-config.php`。如果配置激活失败，锁仍保留以阻止重复安装覆盖已初始化数据。
- 最终安装表单改为原生 POST 到 `/install/setup-config.php`，不再通过 Fetch/History 提交敏感安装事务；许可页和普通步骤无感导航仍保留。
- 新增 `tests/installer-lock.php`，并扩展 `tests/installer-routing.php` 覆盖 setup-config、安装锁恢复态、已安装静态资源退出和无完成令牌 URL。
- 新增 `docs/installer/lock-0.1.17.md` 与 `docs/history/audit/0.1.17.md`。

## 0.1.16 — Installer URL 命名空间与安装状态启动边界

- `public/index.php`：重写安装状态分流。`/` 和所有业务 URL 未安装时只重定向 `/install/`；Installer 不再借用站点根 URL 输出页面。
- `public/index.php`：`/install`、`/install/index.php` 规范化为 `/install/`；已安装后普通 `/install/` 请求返回 `/`。
- `install/include/install.php`：新增 `aq_install_web_base()` / `aq_install_url()` 规范 URL Helper，以及 Session 绑定的安装完成令牌。
- `install/index.php`：服务器端 302 全部改用规范 `/install/` URL；安装成功后先生成完成令牌，再进入 `/install/?step=5&complete=...`。
- `install/template/page.php`：全部步骤链接和 POST Form 显式使用 `/install/`，Runtime 下发 `baseUrl`，不再出现相对 `?step=`。
- `install/static/install.js`：无感导航使用 `installerUrl()` 固定 Installer Namespace；许可 AJAX、数据库测试、语言切换不再读取当前 `window.location.pathname` 拼步骤地址。
- `tests/installer-routing.php`：新增真实 PHP HTTP Server 路由测试，覆盖未安装强制跳转、规范路径、Installer 静态资源和已安装锁定。
- `nginx.htaccess`：从空占位升级为 Nginx/OpenResty Front Controller 示例；正式包构建白名单开始携带该部署规则。
- 新增 `docs/installer/routing-0.1.16.md` 与 `docs/history/audit/0.1.16.md`。

## 0.1.15 — Installer 全局字号层级与表单 URL 修复

- `install/static/install.css`：新增统一 Typography Tokens；将大量 8px～11px 辅助/主要文字提升至 11px～15px，可交互输入与按钮同步增高。
- 欢迎页、许可页、环境检测、数据库选择、站点配置、完成页和固定底栏统一应用新的可读性层级；大屏内容过长时依赖既有内部滚动，不再缩字换空间。
- `install/static/install.js`：无感提交不再读取会被命名控件覆盖的 `form.action` DOM 属性，改为 `form.getAttribute('action')`，修复地址栏出现 `[object HTMLInputElement]`。
- `tools/check-ui.php`：新增 Installer 字号基线与表单 action 属性读取规则，防止极小字号和 DOM named-property 冲突回归。
- 新增 `docs/history/ui/0.1.15.md`、`docs/history/audit/0.1.15.md`。

## 0.1.14 — Installer 欢迎页舞台布局修复

- `install/template/page.php`：将 `.welcome-runtime` 从 `welcome-page` 的独立兄弟节点移入 `.welcome-shell`，改为语义化 `footer`。
- `install/static/install.css`：欢迎卡增加第二行 Footer 布局，移除 Runtime 的视口底部 absolute 定位，解决大屏下主卡与运行信息之间出现数百像素空白。
- Runtime 继续使用轻玻璃材质与顶部细分隔线；桌面整体居中，移动端自动换行并继承触控稳定渲染规则。
- `tools/check-ui.php`：增加 `welcome-shell` 内嵌 Runtime 的结构与 CSS 规则检查。
- 新增 `docs/history/ui/0.1.14.md`、`docs/history/audit/0.1.14.md`。

## 0.1.13 — AqTideEC 客户端与 Package 本地验签

- 新增 `source/core/extension/StoreClient.php`，接入 AEC Catalog / Update / Download API。
- 新增 `source/core/extension/PackageInstaller.php`，执行 SHA-256、Key ID、Ed25519、ZIP 路径与类型边界验证。
- Application 注册 `extensionStore()` 与 `packageInstaller()` 稳定服务。
- 新增 `extension:center:status/search/install` CLI。
- `aq-config-sample.php` 新增 `extension_center` 实例配置；正式源码不硬编码中心域名或公钥。
- 0.1.13 暂只安装 plugin/theme，不为尚未冻结的 AEC 扩展类型提前创建目录。
- 新增 `tests/extension-center.php` 与 `docs/guide/aec-client.md`。

此文件只存在于开发源码包，用于快速定位每个版本“改了哪里、做了什么”。正式包不得包含本文件。

## 0.1.12 — 数据平台、统一身份基础与可追踪数据库升级

### 数据平台基础

- `source/core/data/Connector.php`：新增外部数据连接器统一契约；第三方系统只能通过 Connector 进入 AqTide，不允许 Core 直接识别第三方历史表。
- `source/core/data/ConnectorRegistry.php`：新增连接器注册中心，校验连接器 ID、能力声明与重复注册。
- `source/core/data/Subscription.php`：新增数据订阅与 Outbox；支持 Topic 订阅、JSON Payload、待处理队列、成功确认和失败重试。
- `source/core/database/migrations/0.1.12.php`：新增身份应用、外部身份映射、数据订阅、Outbox、数据库转换历史 5 类系统表。

### 统一身份基础

- `source/core/identity/Identity.php`：新增外部应用注册、Secret Hash 校验、外部身份到本地 `user_id` 映射。
- `source/core/Application.php`：Identity、Subscription、ConnectorRegistry 进入稳定服务容器并提供统一 Getter。
- `source/app/console/Console.php`：新增 `identity:app:create`、`identity:app:list`、`identity:link` 命令。

### Migration / 数据库转换

- `source/core/database/Migration.php`：从只加载 `0.1.0.php` 改为按版本执行全部 Core Migration，并利用 `aq_migrations` 记录 Core / Module 版本。
- `source/core/database/Transfer.php`：源库和目标库迁移前统一升级到当前 Schema，保留已有行数/摘要校验，并写入 `aq_data_transfer_jobs` 供未来后台迁移中心读取。
- `source/app/console/Console.php`：新增 `database:upgrade`，已安装站点可显式升级数据库 Schema。

### 数据订阅 CLI 与审核

- `source/app/console/Console.php`：新增 `data:subscription:add`、`data:subscription:list`、`data:publish`、`data:connector:list`。
- `tests/data-platform.php`：新增 Identity / Subscription / Connector / 0.1.12 Schema 静态测试。
- `tools/audit.php`：数据平台基础测试进入统一审核。
- `docs/arch/data.md`：记录本版本能力与后续后台边界。

## 0.1.11 — 数据库适配层、跨数据库迁移与底部操作统一

### 多数据库适配

- `source/core/database/Adapter.php`：新增统一数据库驱动适配器；负责 MySQL / MariaDB / PostgreSQL 的 PDO 连接、扩展要求、默认端口、表与字段元数据、标识符引用和 PostgreSQL Sequence 修正。
- `source/core/database/Database.php`：运行期连接改为通过 Adapter 创建；新增 `driver()` / `adapter()`，业务层不再自行拼接不同数据库 DSN。
- `install/include/database.php`：Installer 真实连接与表前缀探测复用 Core Adapter，避免安装器和运行期各维护一套驱动连接实现。

### 跨数据库搬迁

- `source/core/database/Transfer.php`：新增 MySQL / MariaDB / PostgreSQL 之间的数据迁移服务；目标库先执行 Migration，再按逻辑表后缀匹配和流式复制。
- `source/core/database/Transfer.php`：迁移保留业务主键；每张表同时校验源/目标行数和 SHA-256 内容摘要，目标已有不同数据时拒绝覆盖。
- `source/app/console/Console.php`：新增 `database:migrate` 命令；目标数据验证完成后使用 `--activate` 才会原子更新 `aq-config.php`，旧配置进入 `storage/private/database-switch/`。
- `tests/database-portability.php`：新增 Adapter / Schema / Transfer 静态可移植性测试，并加入 `tools/audit.php`。
- `docs/arch/db-portability.md`：记录跨库迁移能力、CLI 用法与第三方扩展表安全边界。

### Installer 操作区

- `install/template/page.php`：数据库连接卡片头部删除“更换数据库 / 测试连接”；固定底部改为左 / 中 / 右三段布局。
- `install/template/page.php`：步骤 4 的“上一步”固定最左；右侧顺序固定为“更换数据库 → 测试连接 → 下一步”。
- `install/static/install.js`：数据库卡片进入/退出配置状态时同步显示或隐藏底部三个数据库操作按钮。
- `install/static/install.css`：新增底部三段布局和移动端紧凑排列，在窄屏仍保持上一部和数据库动作的固定位置关系。

## 0.1.10 — 多数据库选择、Redis 可选缓存与触控输入白屏修复

### Installer 数据服务流程

- `install/template/page.php`：站点配置第一屏新增 MySQL / PostgreSQL / MariaDB / Redis 四张画廊卡；前三张为互斥主数据库，Redis 为独立可选缓存；点击“继续配置”后才显示对应连接表单。
- `install/static/install.js`：新增 `initDatabaseConfigurator()` 与数据库卡片状态同步；切换 PostgreSQL 时默认端口自动使用 5432，MySQL / MariaDB 使用 3306；Redis 勾选后才启用 Redis 字段。
- `install/static/install.css`：新增数据库卡片、已选数据库 Badge、Redis 配置区和新的连接 / 站点 / 管理员响应式布局。
- `source/i18n/{zh-CN,zh-TW,en-US}/install/lang_database.php`：三套语言同步数据库选择、Redis 和新字段文案。

### 数据库能力

- `install/include/database.php`：主数据库 Payload 增加 `driver`，支持 `mysql` / `mariadb` / `pgsql`；真实探测按驱动读取服务器、字符集 / Collation 与既有表。
- `source/core/database/Schema.php`：新增 PostgreSQL Schema 编译，将当前 AqTide 0.1.x 建表子集转换为 PostgreSQL 兼容 DDL，并将普通 KEY 转成独立索引。
- `source/core/database/Migration.php`：迁移执行器接收数据库驱动，同一份 Core / Module Schema 由 Schema 编译后执行。
- `source/core/database/Database.php`：运行期数据库入口支持 MySQL、MariaDB、PostgreSQL PDO。
- `install/include/config.php`、`aq-config-sample.php`：站点实例配置正式记录数据库 driver；Redis 启用时写入 cache 配置。
- `source/core/cache/RedisCache.php`、`source/core/Application.php`：Redis Cache 支持密码、逻辑数据库、Key Prefix，并通过容器按配置延迟创建。

### 手机桌面模式白屏

- `install/template/page.php`：在 Installer CSS 下载前使用内联最小检测标记触控设备，避免桌面模式 viewport 绕过移动端降级规则。
- `install/static/install.js`：根据 `navigator.maxTouchPoints` / coarse pointer / hover none 维持 `is-touch-device` 标记。
- `install/static/install.css`：触控设备无论 viewport 多宽都关闭一级实时 backdrop-filter、Root opacity 合成、表单 paint containment 和检测详情 content-visibility；表单改为单列并把输入字号提升到 16px，避免移动浏览器缩放与重绘异常。

### 工程审核

- `install/include/check.php`：PDO MySQL 从“唯一必需扩展”移出，PDO MySQL/MariaDB、PDO PostgreSQL 与 Redis 作为可选数据适配能力展示。
- `tests/installer-smoke.php`：增加驱动支持状态和 PostgreSQL Schema 编译检查，不要求审核环境必须安装数据库服务。
- `tools/check-ui.php`：增加数据库画廊与触控设备桌面模式稳定规则检查。

## 0.1.9 — Installer 移动端刷新稳定与响应式修复

### 移动端渲染稳定

- `install/static/install.css`：针对 Android Chromium / WebView 刷新后欢迎页合成层丢失问题，`<=980px` 关闭一级实时 `backdrop-filter`，使用半透明白层、静态渐变、玻璃边框、内高光和阴影维持材质感。
- `install/static/install.css`：移动端 `welcome-shell` 取消可能参与裁切/合成的装饰伪元素，并允许内容自然纵向展开。
- `install/static/install.css`：Root、Welcome、Install Shell 补齐 `width/max-width/min-width` 约束并禁止横向溢出；标题和说明增加安全换行。

### 移动端布局

- `install/static/install.css`：`<=700px` 重新收紧欢迎页标题、卡片、按钮、运行环境条和内边距，避免桌面设计比例直接缩进手机。
- `install/static/install.css`：接入 `100svh` 与 `env(safe-area-inset-*)`，适配移动浏览器地址栏、底部工具栏和设备安全区。
- `install/template/page.php`：Viewport 增加 `viewport-fit=cover`。
- `install/static/install.css`：手机端禁用 Installer Root 的 opacity 导航合成；无感导航逻辑本身保持不变。

### 工程审核

- `tools/check-ui.php`：新增移动端实时 Blur 降级、`svh`、Safe Area 与 Root 合成规则检查。
- 新增 `docs/installer/mobile-0.1.9.md`、`docs/history/ui/0.1.9.md` 与 `docs/history/audit/0.1.9.md`。
- 产品版本、Installer、默认主题、公共 JS 与 Smoke Test 统一升级到 `0.1.9`。

## 0.1.8 — Installer 玻璃主按钮与渲染性能收敛

### 主操作按钮

- `install/static/install.css`：`.button--primary` 从蓝色实心渐变改成透明白玻璃主按钮；按钮使用浅蓝 / 蓝紫 / 蓝粉轻量折射层、蓝色文字、内高光和低强度投影，不再出现大面积纯蓝色框。
- `install/static/install.css`：欢迎页 `.button--hero` 继续作为唯一主要 CTA，但移除重蓝阴影；Hover 仍保持玻璃而不是切回实心蓝。

### 性能审计与修复

- `install/static/install.css`：确认 0.1.7 卡顿风险主要来自多层嵌套 `backdrop-filter`、34px / 24px 高强度 Blur、大面积 `filter: blur()` 环境光和根视图 translate 动画叠加。
- `install/static/install.css`：真实 `backdrop-filter` 只保留给 `.welcome-shell` / `.install-shell` 一级外壳；内部玻璃组件统一使用半透明表面、边框、内高光和阴影，避免几十个玻璃层反复离屏合成。
- `install/static/install.css`：`--aq-glass-blur-strong` 从 34px 调整到 20px，`--aq-glass-blur-medium` 从 24px 调整到 12px，饱和度同步收敛；视觉主要依赖层次和高光而不是暴力 Blur。
- `install/static/install.css`：移除 Body、Welcome 与 Installer 大型环境光节点上的 `filter: blur()`，背景层次改为静态 radial-gradient。
- `install/static/install.css`：动态进度关闭远景第三粒子层，近景 / 中景保留并降频；进度 fill 增加 paint containment。
- `install/static/install.css`：环境检测卡、表单与协议区域增加 layout/paint containment；检测详情增加 `content-visibility: auto`。
- `install/static/install.css`：无感导航从 180ms opacity + translateY 改为 90ms 纯 opacity，避免整体玻璃树在步骤切换时做 transform 合成。

### 工程审核

- `tools/check-ui.php`：新增真实 backdrop blur 使用数量预算、大面积环境光 blur 检查和玻璃主按钮规则。
- 新增 `docs/arch/performance.md`、`docs/history/ui/0.1.8.md` 与 `docs/history/audit/0.1.8.md`。
- 产品版本、Installer、默认主题、公共 JS 与 Smoke Test 统一升级到 `0.1.8`。

## 0.1.7 — Installer 白色统一画布与强毛砂玻璃

### 用户源码合并

- 以用户上传的 `aqtide-main.zip` 为本版本开发基线，不回退到旧 0.1.6 开发树。
- 保留用户新增的根目录 `.htaccess` 与 `nginx.htaccess` 占位文件；当前两文件为空，不进入正式包白名单，待后续确定 Apache / Nginx 兼容部署规则后再写入真实配置。
- 保留用户对 `install/static/install.css` 中主按钮玻璃高光等改动，并在其基础上统一 Installer 视觉。

### 毛砂玻璃视觉

- `install/static/install.css`：欢迎页重新使用与后续步骤一致的白色页面画布，删除高饱和蓝、紫、青、粉大面积背景，只保留低饱和环境光作为玻璃折射层次。
- `install/static/install.css`：新增 `--aq-glass-*` 统一设计变量；一级外壳使用 34px blur，二级卡片使用 24px blur，并统一透明白层、内高光、边框和阴影。
- `install/static/install.css`：强化 `.welcome-shell`、`.welcome-capability`、`.welcome-safety`、`.welcome-runtime` 的 backdrop-filter 毛砂玻璃。
- `install/static/install.css`：将 `.install-shell`、`.install-header`、`.install-actions`、`.install-progress`、许可组件、检测画廊、表单区域、输入框和通知统一纳入同一玻璃体系。
- `install/static/install.css`：增加 `@supports not (backdrop-filter)` 降级，浏览器不支持毛砂时回退高不透明白色表面，不影响安装可用性。

### 工程与版本

- `config/config_global.php`、默认主题版本、Installer 默认版本、公共 JS、CLI/API fallback 与 Smoke Test 断言统一升级为 `0.1.7`。
- `updata-log.md`、`docs/history/ui/0.1.7.md`、`docs/history/audit/0.1.7.md` 同步记录本次用户源码合并与 UI 调整。

## 0.1.6 — Installer 无感步骤导航

### 导航与状态

- `install/template/page.php`：增加稳定的 `data-installer-root` 根视图与 `data-installer-runtime` JSON 运行上下文；后续步骤切换无需重新执行整份页面脚本。
- `install/static/install.js`：新增 `navigateInstaller()`，使用 Fetch 获取服务器真实 HTML，通过 DOMParser 提取新的 Installer Root，再用 History API 更新 URL。欢迎、协议、检测、配置、完成、语言切换和浏览器前进/后退共用同一套导航机制。
- `install/static/install.js`：普通 GET 导航失败时允许回退到浏览器原生跳转；POST 安装提交失败时不自动重放，避免数据库初始化被重复执行。
- `install/static/install.js`：许可倒计时在切换页面前主动清理；新页面重新读取服务端 Runtime，CSRF、许可状态和步骤保护继续以服务端为真相源。

### UI / 性能

- `install/static/install.css`：增加根视图 180ms 透明度 / 位移切换和轻量网络失败提示，不对 body、宽高或布局属性做动画。
- 无感导航不会重复下载 / 执行 Installer CSS 和 JS；进度条从当前阶段实际百分比继续动画到下一阶段，不再因整页刷新重新起步。
- `tools/check-ui.php`：新增 `navigateInstaller`、DOMParser、History API、Installer Root / Runtime 边界检查。

### 工程与版本

- 产品版本、默认主题版本、Installer 默认版本、公共 JS 与测试断言统一升级为 `0.1.6`。
- 正式包继续由同一开发源码白名单构建，无感导航只依赖浏览器原生能力，不新增第三方前端依赖。

## 0.1.5 — Installer 欢迎页产品化重构

### 欢迎页布局

- `install/template/page.php`：欢迎页从单一居中标题改为 `welcome-shell` 双栏结构；左侧负责 AqTide 品牌、产品定位、开始安装与安全说明，右侧负责内容 / 社区 / AI 三项产品能力介绍。
- `install/static/install.css`：欢迎页改为 1120px 桌面主面板，增加轻量玻璃层次、淡蓝与蓝紫背景环境光、能力卡片和运行环境底栏；保留唯一主 CTA，不重新加入安装步骤导航。
- `install/static/install.css`：补齐 980px / 700px 响应式规则和低高度桌面压缩规则，窄屏自动切换单列，欢迎页不依赖固定桌面高度。

### i18n / 体验

- `source/i18n/{zh-CN,zh-TW,en-US}/install/lang_install.php`：三种语言同步增加产品定位、预计耗时、安全写入边界与内容 / 社区 / AI 能力介绍。
- `tools/check-ui.php`：新增欢迎页 `welcome-shell` / `welcome-capability` 结构检查，继续阻止 `transition: all`、普通 `ease-in` 与缺少 reduced-motion 的实现。

### 工程与版本

- `config/config_global.php`、默认主题 `manifest.json`、Installer 默认版本、公共 JS 与测试断言统一升级为 `0.1.5`。
- 清理开发树中的旧 AqTpl 编译缓存，正式包继续由同一开发源码白名单构建。

## 0.1.4 — Installer 去重与真实动态粒子进度

### 顶部信息去重

- `install/template/page.php`：删除顶部横向步骤导航，保留品牌 / 语言和单一安装进度组件；进度元信息只显示当前阶段名称与百分比，不再重复“步骤 x / 5”。
- `install/static/install.css`：删除 `.steps--horizontal`、`.step*` 相关样式并收紧顶部高度，主内容获得更清爽的视觉层级。

### 动态粒子修复与重构

- `install/static/install.css`：补齐此前漏掉的 `--aq-ease-in-out` 变量。0.1.3 的扫光、手柄呼吸和旧粒子动画使用了未定义变量，导致对应 `animation` 声明在浏览器中失效，这是进度条看起来静态的直接原因。
- `install/template/page.php`：移除 18 个固定 `<i>` 粒子节点，改为近景 / 中景 / 远景 3 层粒子场。
- `install/static/install.css`：三层粒子使用可重复 radial-gradient 贴图和不同速度的 `transform` 动画持续横向推进；粒子密度、亮度和蓝粉点缀分层，运动更明显但不阻塞安装交互。
- `install/static/install.js`：保留页面进入时的安装进度推进，并标记动态状态；粒子持续运动由 CSS 负责，不引入第三方库与高频 DOM 更新。
- Reduced Motion 下继续关闭粒子、扫光和手柄呼吸，只保留静态进度状态。

### 工程与版本

- `tools/check-ui.php`：从“必须存在横向步骤导航”改为“禁止重新引入重复步骤导航”，并新增多层粒子关键帧和 `--aq-ease-in-out` 检查。
- 产品版本、默认主题版本、Installer 默认版本、公共 JS 与测试断言统一升级为 `0.1.4`。

## 0.1.3 — Installer 顶部步骤导航与增强进度反馈

### Installer 布局

- `install/template/page.php`：删除桌面左侧步骤栏，改为顶部横向 5 步导航；新增安装总进度胶囊，并让 `view` 级内容区继续保持独立滚动与固定底部操作区。
- `install/static/install.css`：重构 Installer Shell 为单列布局，顶部包含品牌 / 语言、横向步骤、进度胶囊三层；压缩桌面顶部留白，主内容区重新居中并获得完整横向宽度。

### 动效与环境检测

- `install/static/install.css`：新增淡蓝 → 浅蓝 → 蓝 → 蓝粉渐变进度填充、18 个细粒子、轻扫光、白色手柄微呼吸和推进态光晕；动效只使用明确属性并提供 reduced-motion 降级。
- `install/static/install.js`：根据 `data-progress` 在双 `requestAnimationFrame` 后从上一阶段位置推进到当前阶段；完成阶段增加轻量完成态反馈。
- `install/template/page.php`、`install/static/install.css`：环境检测增加必须项完成度微进度条，与 `required_passed / required_total` 实时渲染结果一致。

### i18n / 工程

- `source/i18n/{zh-CN,zh-TW,en-US}/install/lang_install.php`：同步增加安装进度标签与提示。
- `source/i18n/{zh-CN,zh-TW,en-US}/install/lang_check.php`：同步增加必须项完成度文本。
- `tools/check-ui.php`：新增顶部横向步骤、增强安装进度、粒子层与检测微进度结构审核。
- 产品版本、默认主题版本、Installer 默认版本、公共 JS 与测试断言统一升级为 `0.1.3`。

## 0.1.2 — Installer 欢迎 / 协议 / 环境检测重构

### 安装流程

- `install/index.php`：安装状态机从 4 步调整为 5 步；新增独立许可协议步骤、许可阅读状态 AJAX 标记、10 秒服务器时间门槛、拒绝许可返回欢迎页和新的步骤访问保护。
- `install/include/install.php`：新增许可阅读开始时间、已读状态、开放条件和拒绝状态清理；Installer 默认版本同步到 `0.1.2`。
- `install/template/page.php`：欢迎页从向导内容区拆成独立极简入口；新增完整许可阅读页；环境检测由列表 / 表格改为画廊卡片。

### UI / 交互

- `install/static/install.css`：重做欢迎页、协议页和检测画廊；仍保持固定底部操作区、隐藏外层滚动条、精确 transition、按钮按压反馈和 reduced-motion。
- `install/static/install.js`：新增许可正文滚动到底自动标记、10 秒倒计时解锁、许可状态更新；数据库 AJAX 测试步骤同步移动到第 4 步。
- `source/i18n/{zh-CN,zh-TW,en-US}/install/lang_install.php`：三种语言同步新增 5 步流程和许可阅读文案。

### 工程与版本

- `tools/check-ui.php`：新增环境检测画廊结构、许可页结构和许可倒计时脚本检查。
- `tests/installer-smoke.php`：增加许可开始、滚动完成、接受和拒绝状态的 Smoke Test。
- `config/config_global.php`、默认主题 `manifest.json`、Application 默认版本和公共 JS 版本统一升级到 `0.1.2`。
- `updata-log.md`：补齐 0.1.1 并新增 0.1.2 面向用户的功能记录。

## 0.1.1 — Installer 正式化与设计工程重构

### Installer 流程

- `install/index.php`：从原 3 步简化页面升级为 4 阶段状态流程，增加许可确认、步骤访问保护、AJAX 数据库测试与正式安装 PRG 跳转。
- `install/include/install.php`：增加 Installer Session、嵌套 i18n Key、表单非敏感字段暂存、站点 URL 推断、版本读取与 JSON 响应工具。
- `install/include/check.php`：扩充环境检测为 8 个分类，覆盖 PHP 参数、必需/可选扩展、系统层文件、Core、官方模块、写入权限与安全边界。
- `install/include/database.php`：增加数据库参数标准化、真实连接探测、服务器信息读取、同前缀表冲突保护、站点初始设置写入与安全错误转换。
- `install/include/config.php`：增加临时配置预写与原子激活两阶段流程，继续保持 `aq-config.php` 永不覆盖。

### Installer UI

- `install/template/page.php`：改为桌面向导外壳、左侧步骤导航、右侧固定顶部/底部、欢迎许可、检测折叠组、数据库测试状态与完成安全提示。
- `install/static/install.css`：重写 Installer 视觉体系；禁止装饰性渐变和 `transition: all`，加入按压反馈、精确 easing、隐藏滚动条、响应式和 reduced-motion。
- `install/static/install.js`：加入语言切换、密码显示、真实数据库异步测试、正式安装提交状态；所有服务器返回文字使用 DOM textContent 输出。

### i18n / 版本

- `source/i18n/{zh-CN,zh-TW,en-US}/install/`：三种语言同步补齐新版 Installer 文案结构并保持 Key 一致。
- `config/config_global.php`：产品版本升级到 `0.1.1`。
- `source/core/Application.php`：公开 Theme Context 增加 `site.version`，默认主题不再硬编码版本号。

### 开发质量

- `.agent-skills/emil-design-eng/`：仅开发包保留的 AqTide UI 设计工程适配 Skill，来源于 `emilkowalski/skills`，正式包白名单不会复制。
- `tools/check-ui.php`：新增 Installer UI 设计规则静态检查。
- `tests/installer-smoke.php`：新增 Installer 非数据库 Smoke Test。
- `tools/audit.php`：把 Installer 与 UI 规则加入统一审核链路。

## 0.1.0 — 第一版可运行骨架

### 启动与配置

- `app.php`：建立 AqTide 唯一 Application 启动桥。
- `autoload.php`、`source/core/Autoloader.php`：实现 AqTide 自研命名空间自动加载。
- `config/config_*.php`：建立 Global / Cache / Security 三类产品配置。
- `aq-config-sample.php`：固定站点实例配置格式与“升级永不覆盖”边界。

### Core

- `source/core/Application.php`：装配 Config、Router、Event、i18n、AqTpl 与模块生命周期。
- `source/core/http/`、`routing/`：建立最小 HTTP 与路由链路。
- `source/core/database/`：PDO 数据库、Query、Schema、统一 Migration。
- `source/core/security/`：加入 CSRF、HTML 安全、加密、验证、限流基线。
- `source/core/cache/`：加入 File / Redis 缓存接口。

### AqTpl

- `source/core/template/`：实现 Loader、Compiler、Runtime、Cache、Dependency、SafeHtml。
- 支持 `{view}`、`{embedview}`、`{layout}`、`{section}`、`{if}`、`{each}`、`{text}`、`{asset}`、`{route}`、`{hook}`、`{area}` 与安全变量输出。
- `storage/cache/template/`：编译 PHP 与依赖元数据缓存位置。

### i18n

- `source/i18n/zh-CN`、`zh-TW`、`en-US`：建立完全同构语言树。
- 覆盖 install/admin/site/api/user/blog/forum/ai/media/notification/search/extension/queue/update 领域。

### Module

- `modules/user`、`blog`、`forum`、`ai`、`media`、`notification`、`search`：建立一级官方模块入口、Schema 与 src 服务边界。
- Forum 与 Blog、AI 保持一级业务关系，不互相侵入 Core。

### Theme / DIY

- `extensions/themes/default/manifest.json`：主题身份与 Design Token。
- `views/`、`fragments/`：首个 AqTpl 默认主题。
- `units/`、`presets/`：建立 AqUnit / Preset 数据边界，为 AqDIY 留出稳定接口。

### Installer / Static

- `install/`：真实 PHP 扩展检测、核心文件检测、目录权限检测、真实 PDO 数据库连接、Schema 初始化与 `aq-config.php` 原子生成。
- `public/static/`：统一 CSS / JS / Image / Font / Vendor。
- `public/index.php`：正常站点与 Installer 安全分流。

### 工程质量

- `docs/rules/ai.md`：固定 AI 四大代码规则。
- `docs/rules/code.md`、`CODE-REVIEW.md`：固定编码和审核门槛。
- `tools/audit.php`：统一运行源码、i18n、AqTpl、Smoke 与安全测试。
- `tools/build-release.php`：从同源开发树生成严格白名单正式包。
- `docs/history/audit/0.1.0.md`：记录首版自动检查与人工边界审核结果。
## 0.1.58 — 后台安全入口标签页隔离

- 后台安全入口改为“每个标签页首次进入验证、同标签页刷新恢复”的交互模型。
- 服务端在 Session 中维护多个短期标签页凭证摘要，页面桥接和后台 API 都必须验证凭证。
- 新标签页/新窗口不共享 `sessionStorage` 入口凭证；退出时清除当前标签页凭证。
- 安全入口 POST 增加按 IP 限流，后续专属 Key 仍需在服务端扩展为真正的二次认证。
<!-- 文件说明：AqTide 历史开发记录与版本级实现摘要。 -->
