<!-- 文件说明：AqTide Bug 修复知识库；遇到同类问题先查这里，再定位源码，避免重复踩坑。 -->
# AqTide Bug 修复知识库

> 这里只记录**真实出现过并定位根因**的问题。每次修 Bug 后同步补充；不能只写“已修复”。

## 使用方法

排查新问题前先搜索：Bug 编号、问题家族前缀、错误码、页面、类名、数据库驱动、关键报错文字。若找到相似记录，先确认根因是否一致，再决定是沿用同一前缀递增编号，还是建立新的问题家族。

---

## Bug 编号规则

- 每条标题使用“英文稳定编号 + 中文问题说明 + 版本号”：`WELCOME-FLICKER-1（欢迎页/主内容区/闪屏/抖动类）`。
- 英文编号负责稳定检索：问题家族前缀使用大写英文短语，序号从 `1` 开始，同一类问题递增 `-2`、`-3`。
- 中文说明必须写清页面、具体位置和现象类别，例如“安装器欢迎页/时间卡片/字体切换闪屏类”。
- 不同根因或不同能力域使用新的英文前缀，例如 `FONT-PRELOAD-1（安装器欢迎页/字体资源/加载延迟类）`。
- 编号一旦使用不得复用；标题同时保留版本号，版本升级不改变 Bug 编号。

## USER-EMAIL-VALIDATION-1（前台注册/邮箱字段/格式校验过宽类）— 短邮箱被错误接受（0.1.85）

**版本/日期**

0.1.85 / 2026-08-15

**现象**

前台注册可以提交 `11@qq.com` 这类明显不合规的短地址；原校验只调用 `FILTER_VALIDATE_EMAIL`，没有检查邮箱本地部分长度和域名结构。

**根因**

PHP 的基础邮箱过滤器主要判断输入是否符合通用语法外形，不能代替产品对公共互联网邮箱格式的收紧策略，也不能证明邮箱真实存在或属于当前用户。

**修复方式**

将邮箱规则集中到 `source/core/security/Validator.php`：要求本地部分至少 3 个字符、禁止空白和连续点、限制长度、校验域名标签与顶级域名结构，并对 QQ 数字邮箱拒绝少于 5 位的 QQ 号形式。注册服务和公共验证函数统一复用该实现，不限制 QQ、网易、Gmail、Outlook 或其他合法邮箱域名。

**关键文件**

- `/source/core/security/Validator.php`
- `/modules/user/src/UserAuth.php`
- `/source/function/function_validate.php`
- `/tests/admin-auth.php`

**回归测试**

- `php tests/admin-auth.php`
- 合法 `12345@qq.com`、`abc@qq.com`、`user@163.com`、`user@gmail.com`、`user@outlook.com` 样例通过。
- 非法 `11@qq.com`、`user@bad`、`a..b@qq.com`、含空格地址拒绝且不写入用户。

**同类问题排查提示**

客户端 `type=email` 和服务端 `FILTER_VALIDATE_EMAIL` 都不能证明邮箱所有权。格式校验必须在服务端统一实现；如果产品要求“邮箱真实可收信且属于本人”，还必须增加验证码发送与确认流程，不能靠域名白名单或前端正则冒充验证。

## ADMIN-ENTRY-FLICKER-1（后台入口/安全门/刷新闪屏类）— 刷新先显示安全验证页再回到后台（0.1.65）

**版本/日期**

0.1.65 / 2026-08-14

**现象**

刷新 `/aq-admin`、后台登录页或设置页时，页面先显示完整安全验证页，随后又跳回后台，造成明显闪屏和布局抖动。

**根因**

服务端把后台业务入口本身当成安全验证页的渲染分支；浏览器每次刷新先收到安全页 HTML，再由前端读取当前标签页凭证并跳回后台，导致两个完整页面连续替换。

**修复方式**

新增独立 `/aq-admin/security` 安全页面。后台业务入口始终返回稳定 SPA 壳，由客户端在挂载 Vue 前静默检查当前标签页凭证；凭证有效直接进入后台，无凭证或失效才跳转独立安全页。后台 API 继续执行服务端安全校验，凭证改由 sessionStorage 与请求头传递，不再进入 URL。

**关键文件**

- `/source/app/admin/Admin.php`
- `/source/app/admin/views/app.php`
- `/admin/src/main.js`
- `/admin/src/security-entry.js`
- `/admin/src/config/runtime.js`
- `/admin/src/api/http.js`
- `/tests/admin-auth.php`

**回归测试**

- `php tests/admin-auth.php`
- 未验证访问 `/aq-admin` 与 `/aq-admin/login` 返回稳定后台壳，不包含安全页面 HTML。
- `/aq-admin/security` 单独返回安全验证页；无凭证访问后台 Session API 仍返回 `403 security_required`。

**同类问题排查提示**

安全门页面不能和受保护业务壳共用同一个服务端 HTML 分支。首帧应由稳定壳承载，安全状态在壳挂载前静默确认；业务 API 仍必须在服务端拒绝无凭证请求，不能只依赖前端跳转。

## ASSET-THEME-1（后台安全验证页/插图资源/深浅主题错配类）— 浅色页面显示深色素材背景（0.1.64）

**版本/日期**

0.1.64 / 2026-08-14

**现象**

后台安全验证页在浅色毛玻璃主题下复用深色安全插图资源，资源预览或旧缓存可能使插图周围出现黑色视觉背景，和浅色页面不协调。

**根因**

安全入口只有一个通用资源名，页面没有明确区分浅色素材与深色素材；同时浏览器可能继续使用旧资源缓存。原 PNG 本身虽带 Alpha，但资源语义和缓存边界不清晰。

**修复方式**

新增 `security-entry-light.png` 并让浅色安全入口固定引用该资源；保留原 `security-entry.png` 给深色场景使用，通过独立文件名避免旧缓存继续命中。

**关键文件**

- `/public/static/image/admin/security-entry-light.png`
- `/source/app/admin/Admin.php`
- `/tests/admin-auth.php`

**回归测试**

- `php tests/admin-auth.php`
- 资源文件存在性与 HTML 引用检查。

**同类问题排查提示**

主题专用图片不能只依赖通用文件名；检查图片 Alpha、页面主题、缓存版本和实际 HTML 引用，不能只根据图片预览器的黑色透明底判断文件是否真的有黑色背景。

## USER-AUTH-2（前后台用户会话/管理员入口/身份分裂类）— 后台退出后前台仍显示登录且管理员入口缺失（0.1.63）

**版本/日期**

0.1.63 / 2026-08-14

**现象**

管理员或超级管理员登录后台后，前台没有稳定显示“后台管理”入口；后台安全退出后，前台仍可能显示已登录状态，表现为同一个账号被拆成两个用户。

**根因**

后台使用 `_aq_admin`，前台使用 `_aq_user` 两套 Session。前台用户上下文还缺少 `status` 字段，`UserService::canAccessAdministration()` 因此把已经显示为“管理员”的用户误判为不能进入后台。

**修复方式**

后台管理员与前台用户统一使用 `_aq_user` Session，后台和前台退出都会清理同一用户会话；旧 `_aq_admin` 只在升级后的首次访问时迁移并清理。前台用户上下文沿用已验证的 active 状态和角色，只有 `administrator` / `super_administrator` 显示后台入口，普通 `member` 不显示。

**关键文件**

- `/source/app/admin/AdminAuth.php`
- `/modules/user/src/UserAuth.php`
- `/modules/user/Module.php`
- `/source/core/Application.php`
- `/extensions/themes/default/fragments/navigation.php`
- `/tests/admin-auth.php`

**回归测试**

`tests/admin-auth.php` 覆盖管理员登录后前台后台入口、后台退出同步前台退出、前台退出同步后台退出，以及普通会员不能进入后台。

**同类问题排查提示**

用户身份只保留一套主 Session；用户组决定前台能力，管理组/Capability 决定后台能力。页面菜单只能反映服务端已验证结果，不能用单独的前台或后台登录态拼接身份。

## ADMIN-SECURITY-5（后台运行/入口凭证轮询/重复验证类）— 操作后台时被自动打回安全验证（0.1.62）

**版本/日期**

0.1.62 / 2026-08-14

**现象**

管理员已经登录并在后台修改设置或切换页面时，入口凭证五分钟到期后，前端轮询会自动跳回安全验证页，打断当前操作。

**根因**

把“进入后台前的标签页门禁”错误地延伸成“后台运行期间的持续可见认证”。Vue 应用定时调用安全会话接口，凭证过期后直接清理令牌并跳转；后台管理员 Session 和入口凭证没有按生命周期分层。

**修复方式**

页面级入口仍要求标签页凭证，新标签页/新窗口没有凭证时继续显示独立安全验证页。管理员登录成功后，后台 API 使用服务端管理员 Session 和 Capability 作为运行期认证与授权边界；已有标签页凭证过期时由服务端静默续期，前端移除运行期间的轮询跳转，不再在 Dashboard、设置和保存操作中弹出安全验证。

**关键文件**

- `/source/app/admin/AdminSecurity.php`
- `/source/app/admin/Admin.php`
- `/admin/src/App.vue`
- `/tests/admin-auth.php`

**回归测试**

`tests/admin-auth.php` 覆盖未通过入口时仍被拦截、已登录管理员无入口请求可继续访问后台、入口凭证过期静默续期和新标签页继续被拦截。

**同类问题排查提示**

先区分页面入口门禁、管理员身份认证和功能 Capability 授权三个生命周期。安全门只负责进入后台，不能在后台每个操作或固定轮询中重复制造可见验证；但页面入口、新窗口和未登录 API 仍必须保留服务端安全边界。

## ADMIN-SECURITY-4（后台安全入口/刷新首帧/闪屏类）— 安全验证页与后台登录页切换时闪屏（0.1.61）

**版本/日期**

0.1.61 / 2026-08-14

**现象**

刷新后台登录页时，浏览器先短暂显示安全验证页面，再自动跳回管理员登录页，形成页面闪现；安全凭证有效时仍需要等待 JavaScript 跳转。

**根因**

安全入口页面在服务端直接输出可见的验证卡片，浏览器随后才通过 `sessionStorage` 读取当前标签页凭证。有效凭证的异步恢复发生在首帧之后，导致安全验证 UI 与目标登录 UI 先后进入可视状态。

**修复方式**

安全入口改为独立的稳定前置页面：服务端首帧输出与后台登录页一致的浅色毛玻璃中性壳层，默认固定占位并隐藏验证卡片；客户端先静默检查当前标签页凭证，凭证有效时直接桥接到登录页，无凭证或凭证失效时再显示安全验证卡片。后台运行期间增加定时和回到前台时的自动校验，失效后自动回到安全入口，不依赖手动刷新。

**关键文件**

- `/source/app/admin/views/security.php`
- `/admin/src/assets/styles/admin.css`
- `/admin/src/security-entry.js`
- `/admin/src/App.vue`
- `/docs/rules/development.md`

**回归测试**

`tests/admin-auth.php`、`tests/smoke.php`、`npm run build`、浏览器普通刷新/新标签页安全入口验证；项目规则检查与正式包边界检查通过。

**同类问题排查提示**

新增登录、安全验证、权限门或路由守卫时，首帧必须是稳定的中性壳层；禁止先显示将被拦截的业务页面，或先显示验证页再通过脚本跳回目标页。异步恢复只能切换 `visibility`/`opacity` 或固定占位状态，不能通过反复插入和移除布局制造闪屏、抖动或跳位。

## ADMIN-SECURITY-3（后台退出登录/同标签安全状态/重复验证类）— 退出账号后同标签页再次触发安全验证（0.1.61）

**版本/日期**

0.1.61 / 2026-08-14

**现象**

管理员或超级管理员在同一个后台标签页点击退出后，返回登录页又被要求重新完成安全验证；用户必须再次点击安全入口，且等待页面跳转，操作被打断。

**根因**

后台退出流程同时清理了服务端标签页凭证和浏览器 sessionStorage 凭证。账号会话与标签页安全信任没有分离，导致“退出账号”被错误地当成“关闭当前安全标签页”处理。

**修复方式**

账号退出只撤销管理员登录会话，不撤销当前标签页的短期安全凭证；凭证有效期收敛为 5 分钟。新标签页/新窗口没有当前标签页凭证，仍必须经过安全入口。后台 Vue 应用每 30 秒并在标签页回到前台时自动检查凭证，失效后自动跳转安全入口。

**关键文件**

- `/source/app/admin/AdminSecurity.php`
- `/source/app/admin/Admin.php`
- `/admin/src/security/entry.js`
- `/admin/src/stores/session.js`
- `/admin/src/App.vue`
- `/tests/admin-auth.php`

**回归测试**

`tests/admin-auth.php` 覆盖同标签页退出后安全状态保留、新标签页仍被拦截、5 分钟凭证期限和后台自动检测。

**同类问题排查提示**

管理员退出登录只应清理账号会话；标签页安全入口、专属 Key 和设备信任属于独立安全层，不能绑定在同一个 logout 清理动作中。

## ADMIN-LAYOUT-1（后台根节点/大屏布局/毛玻璃类）— Vue 后台被加载态网格错误缩窄（0.1.60）

**版本/日期**
0.1.60 / 2026-08-14

**现象**
后台在宽屏上只占中间一小块区域，左右出现大面积空白，导航和内容不像完整管理中心。

**根因**
Vue 挂载节点一直保留 `aq-admin-loading` 的 `display: grid` 与 `place-items: center`，后台壳被当作一个内在尺寸网格项居中，而不是铺满根节点。

**修复方式**
后台根节点增加独立宽度/高度约束，Vue 挂载完成后移除加载类；后台壳改为最大宽度响应式玻璃布局，并补齐窄屏侧栏状态。

**关键文件**
- `/source/app/admin/views/app.php`
- `/admin/src/App.vue`
- `/admin/src/assets/styles/admin.css`

**回归测试**
`php tests/admin-auth.php`、`npm run build`；需在 1440px 及以上宽度检查后台壳是否横向铺开。

## ADMIN-ROLE-1（安装器/首个管理员/角色初始化类）— 安装填写的首个管理员被写成普通管理员（0.1.60）

**版本/日期**
0.1.60 / 2026-08-14

**现象**
安装器填写的首个管理员账号登录后只有 `administrator` 角色，无法表达系统最高权限账号。

**根因**
Installer 初始化 `aq_users` 时把首账号角色硬编码为 `administrator`，与产品约定的首账号超级管理员规则不一致。

**修复方式**
初始化 SQL 固定写入 `super_administrator`；前台注册仍只能调用固定写入 `member` 的服务方法。

**关键文件**
- `/install/include/database.php`
- `/modules/user/src/UserService.php`
- `/tests/installer-workflow.php`

**回归测试**
Installer 工作流静态检查确认首账号 SQL 使用 `super_administrator`；后台认证回归继续覆盖两类管理员与普通会员拒绝。

## USER-AUTH-1（前台认证入口/管理员注册/角色越权类）— 游客入口误指向后台且注册角色边界缺失（0.1.59）

**版本/日期**
0.1.59 / 2026-08-14

**现象**
默认主题的游客“登录”和未登录用户中心链接到了 `/aq-admin/login`；用户认证边界尚未形成独立的前台登录/注册流程，容易把前台用户入口与后台管理员入口混在一起。

**根因**
主题导航沿用后台登录命名路由；用户模块只有个人中心壳，没有独立的前台认证 Session 与注册服务。

**修复方式**
新增 `/user/login`、`/user/register`、`/user/logout`，前台认证使用独立 Session、CSRF 和限流；注册服务不接收 role 参数，数据库写入固定为 `member`。后台仍通过 `UserService::canAccessAdministration()` 和 `AdminAuth` 只允许 active `administrator` / `super_administrator`。

**关键文件**
- `/modules/user/src/UserAuth.php`
- `/modules/user/src/UserService.php`
- `/modules/user/Module.php`
- `/source/app/admin/AdminAuth.php`
- `/extensions/themes/default/fragments/navigation.php`
- `/tests/admin-auth.php`

**回归测试**
`tests/admin-auth.php` 覆盖游客入口、前台注册固定 member、普通会员前台身份展示和普通会员正确密码被后台拒绝；`tests/smoke.php`、`tests/template-security.php` 通过。

**同类问题排查提示**
前台用户认证与后台管理员认证必须使用独立入口和 Session；任何前台注册字段都不能映射为 role、adminid、capability 或后台会话。角色差异应在登录后的服务端授权和界面能力中体现，而不是让用户选择角色登录。

## ADMIN-SECURITY-1（后台登录入口/安全验证/直接访问类）— 登录页可绕过安全入口直接访问（0.1.58）

**版本/日期**
0.1.58 / 2026-08-14

**现象**
后台入口原本直接加载管理员登录 SPA，无法在登录页之前插入服务端安全验证；直接访问登录页或登录 API 也没有统一的前置门禁。

**根因**
后台路由只区分 SPA 页面和认证 API，没有独立的登录前 Session 状态，也没有对页面、传统提交和 API 统一执行前置检查。

**修复方式**
新增 `AdminSecurity` 服务端安全门：安全页使用 CSRF 表单提交，验证成功后轮换 Session ID 并写入短时 Session 状态；登录页、传统登录 POST、Session API 和登录 API 在未通过时统一拒绝，退出时清理状态。

**关键文件**
- `/source/app/admin/AdminSecurity.php`
- `/source/app/admin/Admin.php`
- `/source/app/admin/views/security.php`
- `/tests/admin-auth.php`

**回归测试**
`tests/admin-auth.php` 覆盖未验证拦截、验证后放行、登录 API 保护和退出后重新拦截。

**同类问题排查提示**
前端页面跳转不能视为安全验证；任何后续专属 Key、二次认证或设备校验都必须在服务端路由/API 入口再次验证。

## INSTALL-TASK-1（安装器正式安装/安装明细/完成状态颜色类）— 已完成任务仍显示白色（0.1.58）

**版本/日期**
0.1.58 / 2026-08-14

**现象**
正式安装的安装明细中，已经完成的 `8/9`、`9/9` 任务虽然左侧有绿色勾号，文字和背景仍保持白色，完成状态不一致。

**根因**
前端只根据 `kind=table` 给数据表任务添加绿色文字，服务端已经标记为 `status=success` 的普通迁移、设置和模块任务没有被写入 DOM 状态属性，也就无法命中成功样式。

**修复方式**
安装明细节点统一写入服务端 `status`，所有 `success` 任务共享浅绿色背景、绿色标题和详情文字；旧进度数据没有 status 时，数据表任务仍按成功兼容处理。

**关键文件**
- `/install/static/install.js`
- `/install/static/install.css`
- `/tests/installer-workflow.php`

**回归测试**
`tests/installer-workflow.php` 检查任务状态属性和成功样式选择器。

**同类问题排查提示**
安装进度的图标、文字和背景必须使用同一个服务端任务状态，不能只按业务类型判断颜色。

## INSTALL-ADMIN-ENTRY-1（安装器完成页/后台入口/旧路径类）— 进入后台仍跳转 /admin（0.1.58）

**版本/日期**
0.1.58 / 2026-08-14

**现象**
安装完成页点击“进入后台”仍跳转历史 `/admin`，而当前 Vue Admin 的默认入口已经是 `/aq-admin`。

**根因**
完成页模板和正式安装完成响应都硬编码了 `/admin`，没有复用当前后台入口配置。

**修复方式**
Installer 增加后台入口解析辅助函数，读取默认配置及站点配置并执行单段路径校验；完成页首帧使用 `/aq-admin`，安装完成响应再用当前有效入口更新链接。

**关键文件**
- `/install/include/install.php`
- `/install/template/page.php`
- `/install/index.php`
- `/install/static/install.js`
- `/tests/installer-workflow.php`

**回归测试**
`tests/installer-workflow.php` 检查完成页、完成响应和前端链接更新均不再回归 `/admin`。

**同类问题排查提示**
后台入口只允许由统一配置和路由规则生成；安装器、主题导航、完成页和 API 响应不能各自硬编码一套旧路径。

## INSTALL-CHECK-1（安装器环境检测/前端资源/路径失配类）— Vue Admin 生产资源检测沿用旧路径（0.1.57）

**版本/日期**
0.1.57 / 2026-08-14

**现象**
Installer 环境检测页面有必需项无法通过，报告 `public/static/css/admin.css` 与 `public/static/js/admin.js` 缺失，导致不能继续安装。

**根因**
Vue Admin 已按项目静态资源规则迁移到 `public/static/admin/admin.css` 与 `public/static/admin/admin.js`，但 Installer 环境检测仍保留旧的 CSS/JS 路径清单。

**修复方式**
将环境检测的后台生产资源检查同步到 `public/static/admin/`，同时在 Smoke Test 中禁止旧后台路径回归。

**关键文件**
- `/install/include/check.php`
- `/tests/installer-smoke.php`

**回归测试**
`tests/installer-smoke.php`；必需检测项输出 `required_checks=all_passed`。

**同类问题排查提示**
后台构建产物或公共静态资源迁移后，必须同步检查 Installer 环境清单、UI Audit、正式包白名单和部署文档，不能只确认文件已经生成。

## DATABASE-FLICKER-1（安装器数据库步骤/连接结果与底栏/布局重排闪屏类）— 检测状态切换造成页面闪屏（0.1.57）

**版本/日期**
0.1.57 / 2026-08-14

**现象**
数据库连接测试或编辑字段时，连接结果区域和底部检测状态同时变化，页面可能出现短暂白闪、内容跳动或底部按钮位置瞬移。

**根因**
`#database-result` 与数据库检测状态使用 `[hidden] { display: none; }`，状态切换会把元素从布局中移除再重新加入；数据库结果又位于可滚动内容区底部，连续重排会触发 Installer 大面板的重新绘制。

**修复方式**
隐藏状态改为保留稳定占位，仅使用 `visibility: hidden` 隐藏视觉内容；连接详情从可滚动表单移入复用的毛玻璃弹窗，底部检测状态保留固定宽度并作为弹窗入口。检测请求、错误处理和“下一步”安全拦截逻辑不变。

**关键文件**
- `/install/static/install.css`
- `/install/static/install.js`
- `/install/template/page.php`
- `/tests/installer-connection-feedback.php`

**回归测试**
`tests/installer-connection-feedback.php` 新增连接结果与底部状态占位样式断言；并通过 `tests/installer-smoke.php`、`tests/installer-responsive.php`。

**同类问题排查提示**
Installer 中新增动态结果、提示或底栏状态时，不要直接在可滚动区域使用 `display: none` 切换可见节点；优先将可展开详情放进现有弹窗，并让底栏入口和弹窗开合都保持稳定尺寸。

## WELCOME-FLICKER-1（安装器欢迎页/主内容区/闪屏/抖动类）— 首帧内容闪动（0.1.54）
**现象**  
欢迎页刷新时标题区域和时间卡片出现空白、闪动或短暂位移。

**根因**  
标题打字机初始化会在首帧把完整标题替换成隐藏测量层和首字；时间卡片则先输出空节点，再等待 JavaScript 填充，二者都会造成首帧重新布局。

**修复**  
时间卡片改为 PHP 首帧输出当前时间，JavaScript 仅负责后续秒级校准；标题先保持完整文本，延迟后再进入循环打字效果，避免刷新时从空白或单字切换。

**关键文件**  
- `/install/template/page.php`
- `/install/static/install.js`

**回归测试**  
`tests/installer-welcome-layout.php`、`tests/installer-smoke.php`、`tests/installer-responsive.php`。

**以后排查**  
欢迎页新增动态组件时，必须先提供稳定的服务端首帧结构和尺寸，再由 JavaScript 接管实时更新；禁止首帧空节点后再异步填充可见内容。

**布局补充**  
欢迎页是顶部固定品牌/语言入口、中间主内容、底部能力与运行信息三个区域。移动中间区域时不能对其祖先使用 `transform`，否则会把顶部 `position: fixed` 元素限制到中间区域内；应使用区域自身的 `top` 或网格间距调整。

**补充**  
蓝色 Iconfont 图标与 Pixel LCD7 数字还会因字体通过 `@import` 延迟发现而发生备用字体切换；欢迎页现在对两种首屏字体做 preload，并将 Pixel LCD7 改为 block 显示，避免刷新时二次换字形。

## WELCOME-FLICKER-2（安装器欢迎页/字体区域/字体切换闪屏类）— 强制刷新字体闪动（0.1.54）

**现象**  
普通刷新基本稳定，但 `Ctrl+F5` 绕过缓存后，欢迎页内容可能在字体加载完成前出现短暂闪动。

**根因**  
强制刷新会重新下载 HTML、CSS、JS 和字体；即使字体已 preload，浏览器仍可能在字体完成前绘制首屏内容，随后触发 Iconfont 与 Pixel LCD7 的字形替换。

**修复**  
新增欢迎页字体闸门：首帧给主内容、底部能力区和运行信息加 `welcome-fonts-pending` 状态；JavaScript 等待两套本地字体准备完成后，在下一帧切换为 `welcome-fonts-ready`。同时保留 1.4 秒兜底，避免字体资源异常时永久隐藏。

**关键文件**  
- `/install/template/page.php`
- `/install/static/install.css`
- `/install/static/install.js`

**回归测试**  
`tests/installer-welcome-layout.php`、`tests/installer-smoke.php`、`tests/installer-responsive.php`。

**以后排查**  
强制刷新下新增首屏字体或动态视觉组件时，应先输出稳定占位状态，等待资源就绪后再统一揭示；禁止让用户看到备用字体、空节点或中途布局。


## ADMIN-AUTH-1（后台登录页/提交请求/500 错误类）— 登录提交后 500（0.1.47）

**现象**  
后台登录页能打开，但提交账号密码后返回 AqTide 500；Public API 正常。

**根因**  
MySQL 使用 PDO 原生预处理时，同一 SQL 中重复使用同一个命名占位符，例如 `username = :login OR email = :login`，会导致真实 MySQL 参数绑定失败；假 PDO 测试曾错误兼容该写法。

**修复**  
为 username / email 使用独立占位符，并增加真实约束方向的登录回归测试；500 真实异常写服务器日志但不泄漏给浏览器。

**关键文件**  
- `/source/app/admin/` 管理员认证相关代码
- `/tests/admin-auth.php`

**以后排查**  
如果“SQLite/假 PDO 测试正常、MySQL 线上 500”，先检查原生 prepared statement 的占位符复用、驱动差异和参数数量。

---

## ADMIN-AUTH-2（后台登录页/权限入口/越权访问类）— 普通账号进入后台（0.1.47）

**现象**  
非管理员账号在某些流程中能通过后台登录/会话判断。

**根因**  
认证与“是否具备后台访问资格”的授权判断没有完全收口；只验证账号密码不能等价于后台授权。

**修复**  
后台认证强制检查数据库真实 `role + status`；仅 active administrator / super_administrator 具备入口资格，member/停用账号拒绝。后续 Capability 系统进一步逐请求判断权限。

**关键文件**  
- `/source/app/admin/`
- `/tests/admin-auth.php`

**以后排查**  
后台问题先区分 Authentication（你是谁）和 Authorization（你能做什么）；绝不能用“登录成功”替代管理员权限判断。

---

## WELCOME-FLICKER-3（安装器欢迎页/主题初始化与固定区域/刷新闪屏类）— F5 后多区域同时闪动（0.1.54）
**现象**  
普通 F5 刷新时，欢迎页标题、时钟以及左上角品牌等多个区域一起出现闪动；此前只有标题打字机和时钟存在可见变化。

**根因**  
主题运行时在首屏初始化阶段设置 `data-theme-ready`，公共主题 CSS 随即给整页内容增加颜色/阴影过渡；同时字体门控曾隐藏包含品牌的整个 `.welcome-copy`，导致首屏先隐藏、再显示并触发二次绘制。

**修复方式**  
首屏主题只同步 `data-theme`，不广播事件、不启用整页过渡；主题过渡收敛到切换按钮本身。字体门控不再隐藏欢迎页布局，仅保留资源状态标记，服务端首帧结构和尺寸保持稳定。

**关键文件**  
- `/public/static/js/theme/theme-mode.js`
- `/public/static/css/theme/theme.css`
- `/install/static/install.css`
- `/install/static/install.js`

**回归测试**  
`tests/installer-welcome-layout.php`、`tests/installer-smoke.php`、`tests/installer-responsive.php`、项目规则 / 架构 / 源码 / i18n 检查。

**同类问题排查提示**  
刷新时若固定品牌、底部能力盒和主内容同时闪动，先检查首屏是否在 CSS/字体完成后被整体 `visibility` 切换，或是否通过 `data-*` / class 在首帧给整页启用了 `transition`；初始化阶段只允许同步状态，不应广播主题事件或启动视觉过渡。

## ADMIN-BUILD-PATH-1（Vue Admin/静态产物审核/路径漂移类）— UI 审核检查旧静态路径（0.1.53）

**现象**  
Vue Admin 已构建到 `/public/static/admin/`，但 UI 审核仍按旧的 `public/static/css/admin.css` / `public/static/js/admin.js` 判断，造成规则与真实工程漂移。

**根因**  
Vue Admin 架构迁移后，审核工具和开发规则没有同步更新。

**修复**  
统一规则和审核到 `/admin/` 源码 + `/public/static/admin/` 生产产物；把规则文件本身纳入项目审核。

**关键文件**  
- `/tools/check-ui.php`
- `/tools/check-project-rules.php`
- `/docs/rules/development.md`

**以后排查**  
架构迁移不能只改业务代码；必须同时搜索 README、规则、Audit、构建器和边界检查中的旧路径。
## ADMIN-SECURITY-2（后台登录入口/标签页隔离/跨标签页放行类）— 新标签页复用共享安全 Session（0.1.58）

- 版本/日期：0.1.58 / 2026-08-14
- 现象：安全验证通过后，原实现只记录共享 PHP Session；同一浏览器打开新标签页或新窗口时可能直接进入后台，不符合“新地方重新验证”的要求。
- 根因：服务端只能看到共享 Cookie Session，未区分浏览器标签页上下文。
- 修复方式：使用服务端短期不透明标签页凭证摘要 + 浏览器 `sessionStorage`，页面桥接和每个后台 API 请求均要求凭证；入口 POST 增加 IP 限流。
- 关键文件：`source/app/admin/AdminSecurity.php`、`source/app/admin/Admin.php`、`admin/src/security/entry.js`、`admin/src/security-entry.js`、`admin/src/api/http.js`。
- 回归测试：`tests/admin-auth.php` 覆盖无凭证拦截、桥接恢复、凭证 API 校验和退出清理；浏览器覆盖同标签页刷新与新标签页重新验证。
- 同类问题排查提示：不能只判断 PHP Session；进入页面、登录 API、业务 API 必须统一检查标签页入口凭证。`sessionStorage` 不是专属 Key，后续 Key 仍需服务端校验和限流。
<!-- 文件说明：AqTide Bug 修复知识库与同类问题排查提示。 -->
