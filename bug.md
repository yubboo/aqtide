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
