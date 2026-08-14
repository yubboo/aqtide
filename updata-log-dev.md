<!-- 文件说明：AqTide 开发包专用详细更新日志；记录每版本具体文件、路径、实现和验证。 -->
# AqTide 开发详细更新日志

## 0.1.69 — 默认主题 static 资源层与主题原始资源路由

- `/extensions/themes/default/static/`：新增主题运行时资源层，按 `images/`、`fonts/`、`css/`、`js/` 分类；模板目录继续留在主题根目录功能目录中。
- `/extensions/themes/default/static/css/`、`/extensions/themes/default/static/js/`：迁移默认主题 CSS/JavaScript 源文件，并保留 `common/forum/blog/ai/editor` 能力分类。
- `/source/core/extension/ThemeManager.php`：主题编译资源改从 `static/css/`、`static/js/` 读取；新增受父主题继承约束的图片/字体物理路径解析和路径边界校验。
- `/source/core/theme/Assets.php`：新增主题原始图片/字体 URL、MIME 类型白名单、长期缓存、ETag 和 `nosniff` 响应；CSS/JavaScript 编译缓存位置保持不变。
- `/source/app/site/Site.php`、`/source/core/routing/Router.php`：新增主题原始资源路由和 catch-all 路径参数，支持字体包或图片子目录。
- `/source/core/template/Runtime.php`、`/source/core/template/Compiler.php`：新增 `{theme-static images/path.svg}`、`{theme-static fonts/package/name.woff2}` 调用。
- `/tests/theme-system.php`：增加 `static` 四类目录、主题图片 URL 和静态资源路由回归断言。
- `/tools/check-architecture.php`、`/tools/check-project-rules.php`：检查主题 `static` 分类和禁止旧根级 CSS/JS 文件回流。
- `/AGENTS.md`、`/.agent-skills/aqtide-project/SKILL.md`、`/docs/rules/`、`/docs/arch/`：补充主题 `static` 目录、系统公共静态资源隔离和图片/字体调用规则。

### 验证

- `php tests/theme-system.php`
- `php tools/check-source.php`
- `php tools/check-template.php`
- `php tools/check-architecture.php`
- `php tools/check-project-rules.php`
- `php tests/smoke.php`
- `git diff --check`
- `php tools/audit.php`
- `tools/package-dev.ps1 -Version 0.1.69`
- `tools/package-release.ps1 -Version 0.1.69`

## 0.1.68 — 后台安全验证过渡动画

- `/source/app/admin/views/security.php`：增加无内联脚本和样式的全屏安全验证过渡层，提供标题、动态百分比、进度条和状态提示；使用服务端 i18n 文本，保留原安全入口表单和 CSP 边界。
- `/admin/src/security-entry.js`：点击提交后启动过渡进度，验证成功时先完成到 100% 再跳转；失败时关闭过渡、恢复按钮并显示错误，标签页凭证、CSRF 和 `return` 路径逻辑不变。
- `/admin/src/assets/styles/admin.css`：使用黑色全屏背景，进度填充只通过 `transform` 更新，入场只使用 `opacity` / `visibility`；复用项目强缓出曲线，并兼容 `prefers-reduced-motion`。
- `/source/i18n/{zh-CN,zh-TW,en-US}/admin/lang_admin.php`：增加验证中和准备管理员登录状态文本。
- `/tests/admin-auth.php`：增加安全过渡模板、脚本和生产 CSS 资源的回归断言。
- 已重新构建 `/public/static/admin/`，版本同步为 `0.1.68`。

### 验证

- `npm run build`
- `php tests/admin-auth.php`
- `php tools/check-source.php`
- `php tools/check-architecture.php`
- `php tools/check-project-rules.php`
- `git diff --check`
- `php tools/audit.php`：核心源码、架构、i18n、模板、后台认证、Smoke、安全和主题迁移检查通过；Installer 真实安装保护、HTTP 路由和 UI 设计工程仍报告当前已知的环境/历史基线问题。

## 0.1.67 — 默认主题根目录结构修正

- `/extensions/themes/default/`：将默认主题页面模板从多余的 `templates/` 子目录提升到主题根目录，形成 Discuz 式的 `common/`、`site/`、`forum/`、`blog/`、`ai/`、`user/`、`error/`、`layouts/` 分类；主题 CSS、JS、图片、units、presets 和 i18n 仍按各自职责目录归类。
- `/source/core/extension/ThemeManager.php`：模板路径改为主题根目录同名路径；修复父主题链缓存键错误，并对父主题循环直接抛出异常。
- `/source/core/template/Loader.php`：查找顺序固定为当前主题根目录 → 父主题根目录 → 默认主题根目录，移除 `source/app/site/templates/` 旧 fallback。
- `/source/app/console/Console.php`、`/tools/check-template.php`：编译和检查直接扫描活动主题根目录，跳过 `units/` 与 `i18n/` 后再按 `units/` 逻辑路径编译，避免重复执行。
- `/tools/check-source.php`、`/tools/check-architecture.php`、`/tests/theme-system.php`：增加主题根目录模板边界和旧 `source/app/site/templates/` / `templates/` 包装层检查。
- `/AGENTS.md`、`/.agent-skills/aqtide-project/SKILL.md`、`/docs/rules/theme-system.md`、`/docs/arch/overview.md`、`/docs/arch/stack.md`：同步主题根目录规则，明确系统提供模板引擎和 AqTpl 能力，具体默认主题模板由主题自己维护。
- 版本同步到 `0.1.67`，更新 README、LICENSE、Installer fallback、Admin/Vue 包版本、模块版本、部署命令和主题描述文件。

### 验证

- `php tools/check-source.php`
- `php tools/check-template.php`
- `php tools/check-architecture.php`
- `php tools/check-project-rules.php`
- `php tests/theme-system.php`
- 待完成：全量 `php tools/audit.php`、dev/release 双包和 release boundary 检查。

## 0.1.66 — 主题模板、CSS 与资源编译迁移

- `/source/core/extension/ThemeManager.php`：移除主题 `manifest.json` 读取，新增 `default_*.json` 唯一描述文件解析、父主题链、`templates/`、`units/` 和主题资源路径校验。
- `/source/core/template/Loader.php`：模板查找顺序改为当前主题 `templates/` → 父主题 `templates/` → `/source/app/site/templates/`；`units/` 继续作为主题单位目录，不再读取旧 `views/` / `fragments/`。
- `/source/core/template/Compiler.php`、`/source/core/template/Runtime.php`：新增 `{theme-css bundle}` 和 `{theme-js bundle}` 系统标签。
- `/source/core/theme/Assets.php`：新增主题 CSS/JavaScript 合并编译器，按父主题到子主题顺序生成缓存；编译产物分别写入 `/storage/cache/theme/css/` 和 `/storage/cache/theme/js/`，缓存元数据带应用版本和源文件依赖时间。
- `/source/app/site/Site.php`、`/source/core/http/Response.php`：增加受控主题资源路由和文本/CSS/JavaScript 响应能力，仅允许输出当前活动主题资源。
- `/source/app/site/templates/`：承接官方布局、公共头部、底部、导航、认证、论坛、博客、AI、错误页和用户页模板；模板内置条件、循环、路由、权限上下文和 AqTpl 标签，主题开发者不需要重复实现模板语法。
- `/extensions/themes/default/default_aqtide.json`：替代旧主题 `manifest.json`；默认主题设计变量和支持能力继续由主题描述文件声明。
- `/extensions/themes/default/css/`：新增 `common/variables.css`、`common/base.css` 以及 `forum/`、`blog/`、`ai/`、`editor/` 分类样式；各业务 CSS 通过公共语义变量消费颜色、间距、圆角和阴影。
- `/extensions/themes/default/js/`：迁移前台主题公共、论坛、博客、AI 和编辑器脚本；系统级 `ajax.js`、`upload.js` 与后台 `theme/*` 资源仍保持各自系统边界。
- `/source/app/admin/Admin.php`、`/source/app/admin/views/*.php`：Vue Admin 不再加载前台公共 CSS；后台安全页按需加载活动主题编译公共 CSS。
- `/source/core/extension/PackageInstaller.php`：AEC 包根 `manifest.json` 继续只负责包校验；主题激活前要求存在唯一 `default_*.json`，并在落盘时移除包根 manifest。
- `/install/include/check.php`、`/tools/check-source.php`、`/tools/check-template.php`、`/tools/check-architecture.php`：同步新目录、描述文件、缓存位置和旧入口移除检查。
- `/tests/theme-system.php`：新增主题描述、系统模板、主题资源路由、编译缓存位置和旧运行入口删除回归测试；`tools/audit.php` 纳入该测试。
- `/storage/cache/`：按迁移要求清理旧可重建缓存，并通过 `template:compile` 只重新生成新模板和主题资源缓存。

### 设计与边界

- `/public/static/css/` 不再承载前台主题视觉样式；`/public/static/css/theme/theme.css` 是 Installer/Admin 日夜模式系统资源，仍属于系统静态资源，不是网站主题源文件。
- 主题源文件、主题模板覆盖、主题脚本和主题设计变量均按主题目录维护；系统 AqTpl 负责官方模板语法，后台 Settings Service 后续可在同一编译入口接入变量持久化和缓存失效。
- 未保留旧 Loader、旧描述文件读取或旧 CSS fallback；旧格式只出现在历史说明和 AEC 包格式说明中，不会被运行时代码双格式读取。

### 验证

- `php tools/check-source.php`
- `php tools/check-architecture.php`
- `php tools/check-project-rules.php`
- `php tools/check-template.php`
- `php tests/theme-system.php`
- `php tests/smoke.php`
- `php tests/template-security.php`
- `php tests/admin-auth.php`
- `php bin/aqtide cache:clear`
- `php bin/aqtide template:compile`
- `git diff --check`
- `php tools/audit.php`：主题迁移及既有核心检查通过；Installer 真实安装保护项和既有 UI 设计环境检查仍按原规则报告失败。

## 0.1.65 — 后台安全入口与刷新稳定性

- `/source/app/admin/Admin.php`：新增独立 `/{entry}/security` 页面路由；`/{entry}`、`/{entry}/login`、`/{entry}/settings` 不再根据安全状态切换成安全验证 HTML，而是始终返回稳定 SPA 壳。
- `/source/app/admin/views/app.php`：向后台壳注入独立安全路径，供客户端启动门禁使用。
- `/admin/src/main.js`：Vue 挂载前静默请求安全会话；当前标签页凭证有效时直接挂载后台，无凭证或失效时跳转独立安全页，避免安全页进入后台 SPA 造成闪屏，并保留用户原本要进入的后台路径。
- `/admin/src/security-entry.js`：验证成功后只写入当前标签页存储并跳转后台，不再把入口凭证拼进 URL。
- `/admin/src/config/runtime.js`、`/admin/src/api/http.js`：统一读取独立安全路径；API 发现安全凭证失效时回到独立安全入口。
- `/source/app/admin/Admin.php`、`/source/app/admin/views/security.php`：安全页复用当前主题的 `fragments/header` 与 `fragments/footer`，同时输出日间/夜间两张图片，由首屏主题状态决定可见素材。
- `/admin/src/assets/styles/admin.css`、`/public/static/css/common.css`：增加安全页主题切换样式、暗色公共头尾变量和固定图片占位，避免切换时重排或闪屏。
- `/tests/admin-auth.php`：增加稳定后台壳、独立安全路由和安全页面隔离回归检查，同时保留无凭证 API 403 检查。
- 版本、安装器回退版本、前端包版本与发布文档推进到 `0.1.65`。

### 验证

- `php tests/admin-auth.php`
- `php tests/smoke.php`
- `php tests/installer-smoke.php`
- `php tests/installer-workflow.php`
- `npm run build`
- `php tools/check-project-rules.php`
- `git diff --check`
- 日间/夜间安全页浏览器实测：公共头尾、固定图片占位和夜间黑色素材均正常。
- dev/release 包边界检查

## 0.1.64 — 安全入口浅色透明素材

- `/public/static/image/admin/security-entry-light.png`：新增浅色安全验证页专用透明 PNG，避免浅色毛玻璃页面继续依赖旧的深色资源名。
- `/source/app/admin/Admin.php`：浅色安全入口固定引用 `security-entry-light.png`，原资源仍保留给深色场景。
- `/tests/admin-auth.php`：增加浅色安全入口资源存在性和页面引用回归检查。
- 版本、安装器回退版本、前端包版本与发布文档推进到 `0.1.64`。

### 验证

- `php tests/admin-auth.php`
- `php tests/smoke.php`
- `php tests/installer-smoke.php`
- `php tests/installer-workflow.php`
- `npm run build`
- `php tools/check-project-rules.php`
- `git diff --check`
- dev/release 包边界检查

## 0.1.63 — 统一用户会话与管理员入口

- `/source/app/admin/AdminAuth.php`、`/modules/user/src/UserAuth.php`：后台管理员与前台用户共用 `_aq_user` Session；保留旧 `_aq_admin` 一次性迁移，退出时同时清理旧键，避免升级后残留后台登录态。
- `/source/core/Application.php`、`/modules/user/Module.php`：Core 不再单独生成后台用户上下文，前台主题统一消费 User Module 的用户身份和 active 角色能力。
- `/modules/user/src/UserAuth.php`：前台用户上下文补充已验证的 `status`，使 `administrator` / `super_administrator` 正确显示后台入口。
- `/tests/admin-auth.php`：覆盖后台登录后前台入口显示、后台退出后前台退出、前台退出后后台会话失效和旧认证流程回归。
- `bug.md`：新增 `USER-AUTH-2`，记录前后台双 Session 与管理员入口误判问题。
- 版本与发布文档推进到 `0.1.63`。

### 验证

- `php tests/admin-auth.php`
- `php tests/smoke.php`
- `php tests/installer-smoke.php`
- `php tests/installer-workflow.php`
- `npm run build`
- `php tools/check-project-rules.php`
- `git diff --check`
- dev/release 包边界检查

## 0.1.62 — 后台安全入口与管理员会话边界

- `/source/app/admin/Admin.php`：入口页面继续严格要求标签页安全凭证；已登录管理员访问后台 API、Dashboard、设置和退出接口时改由管理员 Session + Capability 作为运行期安全边界，不再因入口凭证过期打断操作。
- `/source/app/admin/AdminSecurity.php`：增加管理员会话下的入口凭证静默续期，只更新当前标签页已有凭证，不为新标签页创建免验证凭证。
- `/admin/src/App.vue`：移除后台运行期间的安全凭证轮询、可见性检测和自动跳转；安全验证只由独立入口页面负责。
- `/tests/admin-auth.php`：新增已登录管理员无入口请求可继续访问 Dashboard、凭证过期静默续期和前置入口仍需验证的回归断言。
- `bug.md`：新增 `ADMIN-SECURITY-5`，记录后台运行中重复触发安全验证的根因和边界。
- 版本与发布文档推进到 `0.1.62`。

### 验证

- `php tests/admin-auth.php`
- `php tests/smoke.php`
- `php tests/installer-smoke.php`
- `npm run build`
- `php tools/check-project-rules.php`
- `git diff --check`
- dev/release 包边界检查

## 0.1.61 — 后台安全验证会话体验

- `/source/app/admin/views/security.php` 与 `/admin/src/assets/styles/admin.css`：安全入口改为稳定的浅色毛玻璃前置壳层，凭证恢复期间固定占位并隐藏验证卡片，避免刷新时安全页与后台登录页互相闪现。
- `/admin/src/App.vue`：加入后台安全凭证定时检查和回到前台即时检查，凭证失效后自动回到安全入口，不要求手动刷新。
- `AGENTS.md`、`docs/rules/development.md`、`.agent-skills/aqtide-project/SKILL.md`：把认证门、路由守卫和首屏异步恢复的闪屏/抖动防护提升为 P0 编码规则。
- `bug.md`：新增 `ADMIN-SECURITY-4`，记录安全入口刷新首帧闪屏的根因、修复方案和回归要求。

### 变更文件

- `/source/app/admin/AdminSecurity.php`：将标签页安全凭证有效期收敛为 5 分钟；账号退出只清理管理员登录会话，不撤销当前标签页的安全信任。
- `/source/app/admin/Admin.php`：移除两个后台退出路径对安全入口状态的清理，保证同标签页退出后可以直接回到管理员登录页。
- `/admin/src/security/entry.js`、`/admin/src/stores/session.js`：保留当前标签页的 sessionStorage 安全凭证；新标签页和新窗口仍使用独立凭证。
- `/admin/src/App.vue`：增加 30 秒安全状态轮询和回到前台时的即时检测，凭证过期后自动跳转安全入口，不依赖手动刷新。
- `/tests/admin-auth.php`：新增同标签页退出后继续可用、新标签页仍被拦截、五分钟 TTL 和自动检测回归断言。
- 版本与发布文档推进到 `0.1.61`。

### 验证

- `php tests/admin-auth.php`
- `php tests/smoke.php`
- `php tests/installer-smoke.php`
- `npm run build`
- `php tools/check-project-rules.php`
- `git diff --check`
- dev/release 包边界检查

### 未解决技术债

- 当前安全入口仍是“同标签页短期信任”，后续接入专属 Key 时应在同一 `AdminSecurity` 服务边界内叠加服务端校验与限流。

## 0.1.60 — 后台入口与玻璃管理中心

### 变更文件

- `/source/app/admin/views/app.php`、`/admin/src/App.vue`：将 Vue 挂载根节点从加载态网格中释放；恢复完成后移除加载类，避免后台在大屏上被压缩到页面中央。
- `/admin/src/assets/styles/admin.css`：重建后台独立视觉系统，统一安全入口、管理员登录、导航壳、Dashboard、设置表单、状态提示和响应式侧栏的玻璃层、蓝紫色板、边界、阴影与交互反馈。
- `/extensions/themes/default/fragments/navigation.php`、`/public/static/css/common.css`、`/source/i18n/{locale}/user/lang_menu.php`：前台管理员菜单补充明确的后台入口和“管理员专用入口”辅助文案。
- `/install/include/database.php`：安装首个管理员账号的角色由 `administrator` 修正为 `super_administrator`。
- `/source/app/admin/AdminAccess.php`：保留管理员的用户/用户组基础能力，并为超级管理员增加管理员管理、权限管理和安全管理能力标识，供后续模块复用。
- `/source/core/Application.php`：前台上下文直接使用已完成后台授权的 `AdminAuth` 结果，不再在 Core 重复维护角色白名单。
- `/config/config_global.php`、`/admin/package.json`、`/admin/package-lock.json`、`/tools/package-dev.ps1`、测试与发布文档：版本推进到 `0.1.60`，并固定开发包白名单构建。

### 验证

- `php tests/admin-auth.php`
- `php tests/installer-workflow.php`
- `php tests/smoke.php`
- `php tests/installer-smoke.php`
- `npm run build`
- `git diff --check`

### 未解决技术债

- 用户组、管理组和权限管理页面尚未开放；本版本只提供稳定的权限标识边界，后续模块应接入统一 Capability 服务。

## 0.1.59 — 前后台用户认证边界

### 变更文件

- `/modules/user/src/UserAuth.php`：新增前台用户登录、注册、退出和 Session 生命周期；登录与注册按 IP/账号限流，注册只调用固定为 `member` 的服务方法。
- `/modules/user/src/UserService.php`：修复 MySQL 原生预处理下重复命名参数问题；新增不接收 role 参数的普通会员创建方法。
- `/modules/user/Module.php`：新增 `/user/login`、`/user/register`、`/user/logout` 路由，并通过 `public.context` 向主题提供前台用户状态。
- `/source/core/Application.php`：前台公共上下文明确按角色计算 `can_access_admin`，并提供模块上下文扩展点。
- `/source/i18n/{locale}/user/`：补充前台认证页面和错误文案三语种资源。
- `/extensions/themes/default/views/user/auth.php`、`/public/static/css/common.css`：新增与现有主题一致的前台认证页面和响应式样式。
- `/extensions/themes/default/fragments/navigation.php`、`/extensions/themes/default/views/user/index.php`：游客入口改指向前台登录，前台用户退出不再提交后台退出端点。
- `/config/config_global.php`、`/config/config_security.php`、`/admin/package.json`、`/admin/package-lock.json`：版本升级到 0.1.59，并加入前台认证限流策略。
- `/tests/admin-auth.php`：覆盖前台注册固定 member、普通会员前台身份展示、游客入口和普通会员登录后台失败。

### 核心安全边界

- Discuz 的后台 `?app=admin` 与前台 `member.php?mod=logging` 是两条入口；AqTide 对应为 `/aq-admin` 与 `/user/login`，不把角色选择交给前端。
- 前台注册请求没有 role 参数映射，数据库写入由 `UserService::createMember()` 固定使用 `member`；管理员账号不提供前台注册路径。
- 后台页面、登录 API 和业务 API 仍由 `AdminSecurity`、`AdminAuth`、`AdminAccess` 逐请求保护；普通 member 的正确密码只会得到统一失败响应。
- 账户密码只使用 `password_hash/password_verify`；Session 只保存 user ID 与时间戳，不把密码或 Secret 返回给主题。

### 验证

- `php tests/admin-auth.php`：通过。
- `php tests/smoke.php`：通过。
- `php tests/template-security.php`：通过。
- `php tools/check-i18n.php`、`check-template.php`、`check-source.php`、`check-architecture.php`：通过。
- `git diff --check`：通过。
- `npm run build`：通过，后台生产资源保持可发布。
- `php tools/check-release-boundary.php build/release/AqTide-0.1.59-release`：通过。
- 已生成 `build/AqTide-0.1.59-dev.zip` 与 `build/AqTide-0.1.59-release.zip`；正式包 SHA-256 已写入同名 `.sha256` 文件。

### 已知审计环境限制

- 总审计中的 Installer 许可、HTTP 路由和重复安装硬锁按项目保护规则拒绝修改真实工作区安装状态；UI 设计工程保留既有路径提示和 Installer backdrop-filter 数量提示，未与本次用户认证改动相关。

## 0.1.58 — 后台登录前安全入口

### 变更文件

- `/source/app/admin/AdminSecurity.php`：新增后台安全门，复用 Session 与 CSRF，验证通过后轮换 Session ID，并以短时状态允许进入管理员登录。
- `/source/app/admin/Admin.php`：新增安全验证 POST 路由；`/aq-admin` 首屏渲染安全页，`/login`、传统登录 POST、Session API 和登录 API 均受安全门保护；退出时清理安全状态。
- `/source/app/admin/views/security.php`：新增服务端渲染安全验证页，避免在安全门阶段加载 Vue 后台壳。
- `/admin/src/assets/styles/admin.css`：新增黑色安全入口页面的桌面/移动端样式。
- `/public/static/admin/admin.css`：同步 Vue Admin 生产样式构建产物。
- `/public/static/image/admin/security-entry.png`：加入用户提供的安全入口插图，作为真实静态资源加载。
- `/source/i18n/{locale}/admin/lang_admin.php`：补充安全入口三语言文案。
- `/tests/admin-auth.php`：新增直接访问登录页、Session API、登录 API 的拦截断言，以及验证后放行和退出后重新拦截断言。

### 安全边界

- 当前“进入登录”是服务端安全入口确认，不等同于独立密码或二次认证；后续专属 Key 应接入 `AdminSecurity::verify()`，不能只在前端校验。
- 安全入口状态只存 Session，不进入 JSON、Cookie 明文或浏览器持久化存储；CSRF 失败不会建立验证状态。

### 验证

- `tests/admin-auth.php`：通过。
- 本地浏览器验证：安全页视觉渲染、图片加载、按钮跳转 `/aq-admin/login` 均通过。
- `npm run build`：通过。

## 0.1.58 — Installer 正式安装完成状态与后台入口

- `/install/static/install.js`：安装明细节点写入服务端任务 `status`，兼容旧数据表任务，并在安装完成时使用服务端返回的后台入口更新完成页链接。
- `/install/static/install.css`：将成功样式从仅限 `kind=table` 扩展为所有 `data-status="success"` 任务，统一绿色背景、标题和详情文字。
- `/install/include/install.php`：新增 `aq_install_admin_url()`，读取产品默认配置和站点配置，并复用单段小写入口校验，默认返回 `/aq-admin`。
- `/install/template/page.php`、`/install/index.php`：完成页首帧、进度文件和完成响应均改用统一后台入口，不再硬编码 `/admin`。
- `/tests/installer-workflow.php`：新增安装任务成功状态样式和后台入口动态链路回归断言。
- `/bug.md`：登记 `INSTALL-TASK-1` 与 `INSTALL-ADMIN-ENTRY-1`。

## 0.1.58 — 主题、模板与 CSS 归属规则

### 变更文件

- `/AGENTS.md`：登记主题描述文件、系统官方模板、同名覆盖、父主题回退、主题目录分类和主题 CSS 缓存边界。
- `/.agent-skills/aqtide-project/SKILL.md`：把主题命名、模板引擎、覆盖顺序和 `storage/cache/theme/css/` 规则纳入执行手册。
- `/docs/rules/theme-system.md`：新增主题、模板与 CSS 归属专项规则。
- `/tools/check-project-rules.php`：新增主题描述文件、系统模板、主题目录、CSS 缓存和变量公共目录关键边界检查。
- `/tools/check-project-rules.php`：补充主题迁移必须替换旧方案、禁止双格式长期并行读取的规则关键字检查。
- `/docs/rules/code.md`、`/docs/rules/development.md`、`/docs/rules/review.md`：同步代码归属、开发流程和审查清单。
- `/docs/arch/overview.md`、`/docs/arch/stack.md`：同步架构边界和主题资源目录说明，并移除错误的 `{theme-id}_aqtide.json` 表述。
- `/README.md`、`/updata-log.md`：登记面向开发者与站长的规则变更摘要。

### 设计结论

- 主题描述文件使用 `default_*.json`，`default` 固定、`*` 可自定义；`default_aqtide.json` 只是标准示例。
- 系统拥有官方基础模板和 AqTpl 基础语法；主题通过同名模板覆盖，查找顺序为当前主题、父主题、系统模板。
- 主题 CSS 只维护在 `extensions/themes/{id}/css/` 的能力目录，编译结果进入 `storage/cache/theme/css/`；`public/static/css/` 只保留系统级 CSS。
- 主题公共设计变量集中在 `css/common/`，后台修改变量走 Settings Service / 数据库，并在保存后使主题 CSS 缓存失效；Vue Admin 与前台主题样式隔离。
- 主题迁移完成后删除旧 `manifest.json`、旧 `views/` / `fragments/` 入口、旧 CSS 入口和兼容 fallback；旧方案只保留在历史说明中。
- AEC 扩展包根目录的 `manifest.json` 继续作为独立安装包格式，不与主题描述文件混用。

### 验证

- `git diff --check`：通过。
- `rg` 规则扫描：通过，未发现 `{theme-id}_aqtide.json` 的有效规则表述。
- 主题/模板/CSS 具体运行时迁移未在本版本实现，留待下一阶段按本规则实施。

### 未解决技术债

- 现有主题运行时代码仍有历史 `manifest.json` 读取路径；本版本只完成规则登记，下一阶段迁移 ThemeManager、模板 Loader 和默认主题目录，并补充兼容策略与回归测试。
- 迁移阶段不建立双格式长期兼容层；如需升级旧主题，只设计一次性转换或明确失败提示。

## 0.1.57 — Installer 时间盒子垂直位置

- `/install/template/page.php`：在数据库步骤底栏的“更换数据库”左侧新增 `data-database-test-status` 状态节点，并把检测中的、通过、未通过三种文案注入 Installer runtime。
- `/install/static/install.js`：新增 `setDatabaseTestStatus()`，接入字段校验失败、请求失败、连接安全检查结果和检测中状态；沿用 `markDatabaseTestStale()` 在字段修改、数据库类型切换和更换数据库时清除旧状态。
- `/install/static/install.css`：新增紧凑的检测状态胶囊样式，使用图标与文字同时表达状态，并兼容底栏的桌面端和移动端操作布局。
- `/source/i18n/{locale}/install/lang_database.php`：为 `zh-CN`、`zh-TW`、`en-US` 补充检测中、通过、未通过文案。
- `/tests/installer-connection-feedback.php`：新增状态节点、状态链、样式和三语言 Key 的回归断言。
- 核心决策：状态只反映最近一次“测试连接”的综合结果；连接成功但检测到前缀冲突时仍显示“未通过”，因为“下一步”不能继续。
- `/install/template/page.php`：将 `#database-result` 从数据库表单内容区移入 `database-test-modal`，底部状态改为带 `aria-haspopup="dialog"` 的按钮，成功与失败均可查看详情。
- `/install/static/install.js`：新增数据库检测详情弹窗的开合、Escape / Tab 焦点处理和状态图标同步；复用现有连接结果渲染与数据库模式提交事件，不复制一套详情逻辑。
- `/install/static/install.css`：复用既有安装确认弹窗的模糊背景，增加数据库详情弹窗的宽度、滚动边界和状态色，同时保持底栏状态固定宽度。
- `/source/i18n/{locale}/install/lang_database.php`：补充详情弹窗标题、说明和关闭按钮的三语言文案。
- `/tests/installer-connection-feedback.php`：新增弹窗结构、详情节点归属、状态点击链、弹窗样式和多语言 Key 的回归断言。
- `/install/static/install.css`：将隐藏的 `connection-result` 改为保留 `52px` 最小占位并仅隐藏视觉内容；数据库状态胶囊固定 `84px` 宽度，避免检测过程中内容区和底栏按钮重排造成屏闪。
- `/tests/installer-connection-feedback.php`：新增稳定占位回归断言，覆盖连接结果和底部检测状态的隐藏样式。
- `/bug.md`：新增 `DATABASE-FLICKER-1`，记录数据库步骤动态结果切换引发屏闪的根因与排查提示。

- `/install/static/install.css`：在 `@media (min-width: 981px)` 中为 `body[data-step="1"] .welcome-clock` 与触控桌面兼容选择器增加 `position: relative; top: 50px`。
- `/install/static/install.css`：将欢迎页实际生效的 `body[data-step="1"] .welcome-safety` 的 `margin-top` 从 `23px` 调整为 `40px`。
- `/install/static/install.css`：将欢迎页主外壳 `body[data-step="1"] .welcome-shell` 与触控桌面兼容选择器的 `min-height/height` 从 `100svh` 调整为 `88svh`，并将桌面 `welcome-copy` 的 `top` 从 `-36px` 调整为 `50px`。
- `/install/include/check.php`：将前端资源环境检测中的后台 CSS/JS 路径从旧的 `public/static/css|js/admin.*` 同步为当前 Vue Admin 构建产物 `public/static/admin/admin.css` 与 `public/static/admin/admin.js`。
- `/tests/installer-welcome-layout.php`：新增时间盒子 `top: 50px` 精确定位回归断言。
- `/tests/installer-welcome-layout.php`：新增安全提示盒子 `margin-top: 40px` 精确定位回归断言。
- `/tests/installer-welcome-layout.php`：新增主外壳 `88svh` 与主内容 `top: 50px` 定位回归断言。
- `/tests/installer-smoke.php`：新增当前后台生产资源路径存在性与旧路径禁止回归断言。
- 冻结项：底部能力盒子 `top: -75px`、运行信息线、移动端、主题、字体、动效和安装流程未修改。

### 验证

- Installer 欢迎页回归测试。
- Installer 环境检测必需项与 Smoke Test。
- 项目 Smoke、源码、架构、规则、模板和 i18n 检查。
- 0.1.57 dev / release 双包边界检查。

## 0.1.56 — Installer 欢迎页底部间距

- `/install/static/install.css`：在 `@media (min-width: 981px)` 中，将 `body[data-step="1"] .welcome-overview` 与触控桌面兼容选择器的定位从 `top: -56px` 调整为 `top: -75px`。
- 下方 `.welcome-runtime` 运行信息线继续保持原定位，形成能力盒子与信息线之间的上下间隙。
- `/tests/installer-welcome-layout.php`：新增 `top: -75px` 精确定位回归断言。
- 冻结项：移动端、主题切换、暗色调色板、主内容、字体、动效和安装流程未修改。

### 验证

- Installer 欢迎页回归测试。
- 项目 Smoke、源码、架构、规则、模板和 i18n 检查。
- 0.1.56 dev / release 双包边界检查。

## 0.1.55 — Installer 中性黑阶暗色主题

- `/public/static/css/theme/theme.css`：将 dark 主题页面、面板、边框、文字和强调色统一改为中性黑阶，不再使用蓝灰色变量。
- `/install/static/install.css`：移除欢迎页暗色模式中的蓝、紫、青色径向渐变，改为深黑背景、黑色面板和浅黑高光层；按钮、时钟和语言入口同步使用中性灰文字。
- `/tests/installer-welcome-layout.php`：新增暗色黑阶存在性断言，并禁止历史蓝/紫/青色值回归。
- 冻结项：白天配色、主题切换 JS、布局、字体、动画和第 2~7 步安装流程未修改。

### 验证

- Installer 欢迎页主题回归测试。
- 项目规则、架构边界和源码审核。
- 0.1.55 dev / release 双包边界检查。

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
## 0.1.58 — 后台安全入口改为标签页级凭证

### 变更文件

- `/source/app/admin/AdminSecurity.php`：从共享 Session 放行改为 Session 内维护短期标签页凭证，凭证只保存 SHA-256 摘要；验证入口增加 IP 限流。
- `/source/app/admin/Admin.php`：页面桥接支持 `entry` 查询凭证，新增安全会话检查，并要求登录、退出、Dashboard、Settings 全部 API 携带入口请求头。
- `/admin/src/security/entry.js`、`/admin/src/security-entry.js`：使用 `sessionStorage` 和标签页上下文标记，刷新可恢复，新标签页不继承入口状态；验证成功后清理桥接参数。
- `/admin/src/api/http.js`、`/admin/src/main.js`、`/admin/src/stores/session.js`：统一附加入口请求头、处理凭证失效、退出时清理标签页凭证。
- `/admin/vite.config.mjs`、`/public/static/admin/*`：新增安全入口脚本并重新构建后台资源。
- `/config/config_security.php`：新增后台安全入口 IP 限流默认值。
- `/tests/admin-auth.php`：覆盖新标签页拦截、桥接恢复、API 无凭证拒绝和安全会话检查。

### 安全边界

- 这是标签页级入口拦截，不等同于专属 Key 或完整二次认证；后续 Key 必须在 `AdminSecurity::issue()` 服务端校验，且应配合失败限流、审计和安全存储。
- 不使用 `localStorage` 保存入口凭证；未来“记住 Key”应保存不可逆设备证明或短期授权证明，不保存明文 Key。

### 验证

- `php tests/admin-auth.php`：通过。
- `npm run build`：通过。
- 浏览器验证：同标签页刷新自动恢复；新标签页重新显示安全验证；无标签页凭证的后台 API 返回 `security_required`。
<!-- 文件说明：AqTide 开发包的详细变更、文件路径与验证记录。 -->
