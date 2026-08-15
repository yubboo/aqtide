# AqTide 0.1.85

## 0.1.85 邮箱注册校验收紧

- 注册服务统一使用 Core Validator 校验邮箱。
- 拒绝短本地部分、连续点、空白字符、无效域名和 `11@qq.com` 这类不合规地址。
- 不限制具体邮箱服务商，QQ、网易、Gmail、Outlook 及其他合法域名均可使用。

## 0.1.84 Discuz 风格混合模板与 AqUnit
- 主题模板恢复为“HTML 结构为主、必要位置使用模板指令”的可读架构。
- 新增 `{template}`、HTML 注释式 `if/loop`、`{lang}`、`{hook/name}` 兼容写法；循环正式统一使用 `loop`。
- 新增 `{unit common/xxx}` 组件模板调用，默认主题导航迁移到 `units/common/navigation.php`。
- 继续保持主题不承载认证、博客、论坛和 AI 业务能力。

## 0.1.83 安全验证页布局修复
- 安全验证页移除前台公共底部，只保留必要的公共头部。
- 验证卡片在剩余视口中垂直居中，不再因底部栏导致整体偏上。

## 0.1.82 用户菜单文字对比度修复
- 修复首页透明导航下拉用户菜单使用白色文字叠加白色面板，导致右侧文字不可见的问题。
- 用户菜单面板、链接和悬停状态统一使用主题正文颜色。

## 0.1.81 注册用户名支持中文
- 前台注册用户名支持中文，长度调整为 2-64 个字符。
- 前端提示、浏览器约束和服务端校验保持一致，并增加中文用户名回归测试。

## 0.1.80 登录注册页禁止页面滚动
- 登录页和注册页锁定为视口高度，不再触发页面级滚动条。
- 矮屏和移动端压缩认证表单间距，保证认证卡片和底部栏稳定显示。

## 0.1.79 首页锚点滚动修复
- 修复点击“向下查看更多”后 Hero 底部仍露出一截的问题，内容区顶边现在直接对齐视口。
- 首页锚点滚动由主题专属脚本处理，不影响其他页面的公共滚动行为。

## 0.1.77 Teek 风格首页首屏
- 首页首屏改为全屏背景叠加透明导航，中心只保留站点名、语言包文案和下箭头。
- 博客文章和论坛精选主题继续在 Hero 下方的内容门户展示。

## 0.1.76 首页大屏全宽修复
- 修复首页被外层内容容器限制，导致大屏两侧出现大面积空白的问题。
- Hero 改为真正全宽，标题尺寸和居中方式按参考站点重新校正。

## 0.1.75 内容门户首页
- 首页升级为大屏视觉入口、真实博客文章流和论坛精选主题流。
- 博客与论坛数据由各自 Module 提供，Site App 只负责首页 Context 聚合，默认主题负责展示。
- 首页保留 AI、账户和 `site.home.main` 扩展入口，并继续支持三语语言包。

## 0.1.74 首页门户视觉优化
- 首页改为品牌首屏、探索入口和账户行动区的响应式门户布局。

## 0.1.73 全站彩虹滚动条
- 前台主题、Vue 后台和 Installer 统一使用细圆角彩虹渐变滚动条。
- Installer 原先隐藏的内容、许可和安装明细滚动区域恢复可见，并统一滚动条样式。

## 0.1.72 认证页底部可配置链接
- 登录页和注册页底部新增左侧站点名首页链接与右侧语言包链接。
- 右侧链接地址接入后台站点设置，支持站内路径和 HTTP/HTTPS 地址。

## 0.1.71 前台认证页视觉优化
- 登录页和注册页改用独立认证布局，不加载前台公共头部和公共底部。
- 认证页使用主题图片背景、半透明表单卡片和响应式小屏间距，保留原有登录、注册、CSRF 与会话流程。

## 0.1.70 后台响应式三栏布局
- 后台改为顶部栏、左侧菜单、中间内容、右侧辅助栏和底部栏的响应式结构。
- 中等宽度自动将辅助栏下移，手机端保留左侧菜单抽屉，后台认证、权限和 API 不变。

## 0.1.69 默认主题 static 资源层
- 默认主题新增 `static/images`、`static/fonts`、`static/css`、`static/js`，模板仍直接位于主题根目录功能目录。
- CSS/JS 继续由主题引擎编译并缓存到 `storage/cache/theme/`；图片和字体通过受控主题资源路由加载。
- 主题支持 `{theme-static ...}` 调用，并按当前主题、父主题、默认主题回退资源。

## 0.1.68 后台安全验证过渡动画
- 安全入口点击后显示黑色全屏验证过渡，提供动态百分比、进度条和管理员登录准备状态，成功后再进入后台。
- 验证失败会回到原页面并恢复重试；支持 `prefers-reduced-motion`，服务端安全门、CSRF 和标签页凭证逻辑保持不变。

## 0.1.67 默认主题根目录结构修正
- 默认主题页面模板直接放在 `extensions/themes/default/` 根目录，按 `common/`、`forum/`、`site/` 等能力分类，不再创建额外的 `templates/` 包装层。
- Loader 按当前主题、父主题、默认主题查找同名模板，移除 `source/app/site/templates/` 旧运行路径。

## 0.1.66 主题模板与 CSS 编译迁移
- 后台页面刷新始终返回稳定的 Vue 后台壳，安全验证独立为 `/aq-admin/security`，不再出现安全页跳回后台的闪屏。
- 安全入口凭证改由当前标签页存储并通过请求头传递，不再写入 URL；后台 API 继续保留服务端安全校验。
- 安全验证页按统一主题状态切换日间透明素材与夜间黑色素材，并复用前台公共头部、底部片段。

## 0.1.64 安全入口浅色透明素材
- 安全验证页新增浅色专用透明素材 `security-entry-light.png`，浅色毛玻璃页面不再依赖深色素材的视觉背景。
- 保留原 `security-entry.png` 作为深色场景素材，避免深色入口视觉回归。

## 0.1.63 统一用户会话与管理员入口
- 管理员和超级管理员与前台用户共用同一用户会话，后台退出会同步退出前台。
- 前台用户菜单按 active 用户的用户组/管理组能力显示后台管理入口。
- Installer 首个管理员仍固定创建为 `super_administrator`，不会修改现有数据库用户角色。

## 0.1.62 后台入口安全门与后台会话体验
- 安全验证只在进入后台前执行；已登录管理员在后台刷新、切换页面和保存设置时不再被重复打断。
- 后台运行中的入口凭证由服务端静默续期，入口页面仍保持新标签页/新窗口独立验证。

## 0.1.61 后台安全入口会话体验
- 同一标签页退出管理员账号后保留短期安全入口信任，不再重复验证。
- 新标签页/新窗口仍需独立安全验证，安全入口凭证五分钟自动失效，并由后台页面自动检测。

## 0.1.60 后台入口与玻璃管理中心

- 前台管理员菜单新增“后台管理”入口，只有管理员和超级管理员可见。
- Installer 首个管理员账号固定为超级管理员；后续管理员账号不能通过前台注册产生。
- 修复后台大屏布局被加载态网格错误居中，统一后台登录、Dashboard、设置页的毛玻璃视觉。

## 0.1.59 前后台用户认证边界

- `/aq-admin` 是独立后台入口，仅允许管理员和超级管理员。
- `/user/login`、`/user/register` 是前台用户入口；前台注册只产生普通会员，不存在注册管理员功能。
- 前台登录页保持 AqTide 主题视觉，不复刻 Discuz 旧版后台页面。

## 0.1.58 主题、模板与 CSS 归属规则

- 统一主题描述文件命名为 `default_*.json`：`default` 固定，`*` 可自定义，`default_aqtide.json` 为标准示例。
- 明确系统官方模板、主题同名覆盖、父主题回退、主题 CSS 分类和 `storage/cache/theme/css/` 编译缓存规则。

## 0.1.57 Installer 时间盒子垂直位置

- 桌面端欢迎页时间盒子增加 `position: relative; top: 50px`，向下移动一点，保持与主内容的呼吸距离。
- 欢迎页主外壳高度调整为 `88svh`，主内容盒子调整为 `top: 50px`，桌面布局更紧凑。
- Installer 环境检测同步 Vue Admin 当前 `public/static/admin/` 生产资源路径，修复后台资源误报缺失导致无法继续安装的问题。
- 移动端、底部能力盒子、运行信息线、主题和安装流程保持不变。

## 0.1.56 Installer 欢迎页底部间距

- 桌面端欢迎页底部能力盒子上移至 `top: -75px`，与下方运行信息线保留更清晰的上下间隙。
- 移动端、白天/暗色主题、主内容布局和安装流程保持不变。

## 0.1.55 Installer 中性黑阶暗色主题

- 暗色模式改为深黑、黑色和浅黑三层中性灰阶，移除原有蓝灰、紫色和青色渐变。
- 保留白天模式、主题切换、欢迎页布局、字体、动效和安装流程不变。

## 0.1.54 项目开发守则与知识库

- 新增根目录 `AGENTS.md` 与完整 AqTide 项目 Skill，把四大编程原则、成对注释、目录/文件粒度、版本双包、日志和 Bug 知识库固定为项目规则。
- `docs/` 改为 rules / arch / guide / installer / history 分类结构，不再把开发文档全部平铺在根目录。
- 新增 `updata-log-dev.md` 与 `bug.md`，并把这些开发文件纳入自动审核和正式包隔离。
- 正式包命名统一为 `AqTide-{version}-release.zip`，开发包统一为 `AqTide-{version}-dev.zip`。


AqTide 是面向 CMS、强论坛 BBS 与 AI 场景设计的模块化 PHP 平台。0.1.x 当前重点是把启动、配置、安装、路由、模块、国际化、AqTpl、主题与安全边界逐步做成可真实部署和持续演进的基础平台。





## 0.1.53 Installer 全屏欢迎页

- Installer 第一步欢迎页改为全屏产品 Landing：左上品牌、右上语言、中央主安装动作、底部能力介绍，不再使用窄长双栏卡片。
- 欢迎页采用白色低对比渐变与原生 `backdrop-filter` 毛玻璃；桌面端充分利用视口宽度，移动端自动折叠为单列并保留安全区。
- 只调整 Step 1 视觉层，许可、环境检测、数据库配置、站点配置、正式安装与清理流程均保持原有逻辑。

## 0.1.52 Vue Admin 骨架与 Settings Platform

- 前台导航新增账户头像；管理员登录后悬停或键盘聚焦可进入个人中心、后台管理及安全退出。
- `administrator` 与 `super_administrator` 均由服务端统一授权进入后台；Vue Admin 复用既有的 `/aq-admin/api/session` 会话接口。
- `/aq-admin` 是默认且唯一的后台入口；可在 `aq-config.php` 通过 `admin.entry` 改为合法的单段小写路径，Vue 不自行决定角色权限。

## 0.1.45 Installer 语言变量显式化

- `source/i18n/{locale}/install/lang_install.php` 直接定义 `$clang`，`lang_check.php` 定义 `$checklang`，`lang_database.php` 定义 `$dblang`。
- `install/index.php` 在 Locale 白名单校验后一次 `require` 三个语言文件，模板和 Installer 后端都直接数组索引，不再经过 `aq_install_language()` / `aq_install_text()`。
- 三个语言文件仍 `return` 自己定义的同一数组，以保持 AqTide Core i18n 和三语言一致性审核兼容；没有新增第二套语言目录。
- 0.1.44 已验收的顶部动态进度和刷新稳定实现保持冻结，本版本不改 UI 动画。

## 0.1.44 顶部进度 CSP 首屏稳定修复

- 修复 0.1.43 顶部进度在严格 `style-src 'self'` CSP 下首屏变成 0% 的问题：不再依赖 HTML 内联 `style` 初始化 CSS 变量。
- PHP 只输出真实 `data-progress` 数值，外部 `install.css` 在浏览器第一帧直接映射对应 `--aq-install-progress`；刷新时无需等待 JavaScript 再把进度从左侧推进到当前位置。
- 删除 0.1.43 新增的浏览器时间负 `animation-delay` 相位补丁，顶部粒子流、扫光和手柄呼吸恢复 0.1.34 已验收的原始动态实现。
- JavaScript 仍只在用户真实向前切换步骤时执行进度补间；F5 / Ctrl+R 初始化只同步状态，不改写进度几何位置。
- 正式安装页内部真实事务进度、逐表创建、协议圆形倒计时、Installer 扁平 i18n、数据库/Redis 字段反馈均保持不变。

## 0.1.43 顶部动态效果恢复与刷新相位稳定

- 恢复 0.1.34 已验收的顶部阶段进度粒子、扫光与手柄呼吸效果；不再以“修刷新”为理由删除既有功能。
- 顶部真实进度位置继续由 PHP 首屏输出；硬刷新初始化不再由 JavaScript 二次改写进度几何位置。
- 0.1.43 曾尝试使用 CSS 前置时间相位锚点解决刷新扫动；0.1.44 已确认严格 CSP 下内联首屏进度变量被浏览器拒绝才是“进度消失”的直接根因，并移除该相位补丁。
- 正式安装页内部真实事务进度、逐表创建、协议圆形倒计时、Installer 扁平 i18n 和数据库/Redis 字段反馈保持不变。

## 0.1.42 Discuz 风格 Installer i18n 与刷新静态轨道

- 对照 Discuz X5 Installer 的 `source/i18n/*/install/lang_install.php`、`install/index.php` 与 `install_function.php`：采用“语言文件一次加载、单层 Key、模板直接索引”的思路，同时保持 AqTide 既定 `source/i18n/{locale}/install/` 目录和纯数组返回规范。
- Installer 三类语言文件使用单层扁平 Key，并在文件内直接定义 `$clang / $checklang / $dblang`；`install/index.php` 一次 `require` 后模板与后端直接 `$clang['welcome_title']` 读取，不再经过二次语言加载器。
- Installer 已删除 `aq_install_language()` / `aq_install_text()` 二次加载层；后端流程也直接使用 `$clang / $checklang / $dblang`。用户输入、数据库返回、网络错误等动态数据仍按输出上下文显式编码。
- 协议页圆形倒计时改为绝对定位到正文右侧，不再占用 Grid 第二列，因此正文恢复完整宽度；窄屏时圆圈回收到卡片内部。
- 顶部阶段进度条取消粒子平移、扫光和呼吸等持续动画，硬刷新第一帧直接使用服务端真实进度位置；最终安装事务的内部动态进度条仍保留真实 1%-100% 动态效果。
- 最终安装事务不再反向驱动顶部阶段进度条，避免轮询或刷新时顶部手柄产生视觉跳动。

## 0.1.41 Installer 圆形阅读状态与模板 i18n 简化

- 协议正文上移，与右侧阅读状态同一水平起点；倒计时改为独立圆形数字，结束后原位切换为勾选，不再显示长胶囊文字。
- 圆形阅读状态只占右侧固定窄列，不制造额外顶部工具栏高度；协议正文继续承担滚动阅读门槛，服务端确认逻辑不变。
- Installer PHP 模板新增一次性 HTML 安全语言包：`$clang / $checklang / $dblang`，普通语言输出改为 `<?= $clang['welcome.title'] ?>` 这一类直接引用。
- `aq_install_language_view()` 在加载阶段统一完成 HTML 转义并缓存语言文件；原来的 `aq_install_escape(aq_install_text(...))` 重复链从页面模板中移除。
- `<?= ... ?>` 继续作为原生 PHP 模板的标准 echo 简写使用；它不依赖 `short_open_tag`。JavaScript、URL、动态用户数据等非 HTML 语言上下文仍使用各自专用编码，避免为了“写得短”牺牲安全边界。
- Installer 唯一语言目录仍为 `source/i18n/{locale}/install/`，没有新增任何平行语言系统。

## 0.1.40 Installer 协议页 i18n 与阅读状态优化

- 协议页删除原来的整行“正在阅读/已阅读”状态盒，仅保留右上角轻量倒计时胶囊；倒计时结束后原位切换为“已阅读，可确认”，不制造布局位移。
- AqTide 顶部品牌区增加“安装向导”提示，并与 Installer 版本一起由既定 `source/i18n/{locale}/install/lang_install.php` 控制。
- Installer 协议正文不再直接读取根目录 `LICENSE` 展示，改由 `source/i18n/zh-CN/install/lang_install.php`、`zh-TW`、`en-US` 中的 `license.document` 提供；`{version}` / `{seconds}` 使用受控占位符。
- 协议阅读错误、倒计时、完成状态、按钮、底部提示继续统一走 Installer i18n；没有新增 `install/languages/` 或第二套语言加载器。
- 项目开发规则与架构检查新增 Installer i18n 唯一目录约束，防止后续再次绕开既定项目骨架。
- 顶部唯一阶段进度、正式安装事务动态进度、逐表创建过程、刷新稳定、数据库/Redis 反馈等已验收行为均未重写。


## 0.1.39 Installer 外壳上下留白优化

- 仅调整桌面 Installer 最外层上下留白，不改顶部统一进度条、主内容 Stage、固定底栏或正式安装事务进度逻辑。
- 常规桌面视口上下各保留约 50px 空间，使整个安装器不再贴近浏览器可视区上下边缘；效果对齐 0.1.38 环境检测页截图中更舒展的目标间距。
- 短屏桌面自动降为约 24px 上下安全留白，并继续由内部内容区滚动，避免为了留白把页面撑出视口。
- 0.1.38 已修复的刷新静止、单进度原则、数据库/Redis 字段级错误提示以及正式安装逐表动态过程全部保持不变。

## 0.1.38 Installer 基线回退与刷新稳定

- Installer 交互重新以 0.1.34 为稳定基线，只保留已经明确验收的后续需求：正式安装单表动态进度、常驻密码小眼睛、数据库/Redis 字段级连接错误提示。
- 环境检测页删除第二条“必须项完成度”进度条；除顶部统一阶段进度外，只有正式安装事务页保留独立动态进度条。
- 顶部进度的真实位置由 PHP 首屏直接输出，数据库步骤服务端与前端使用同一 48/52 状态，硬刷新不再先画默认位置再由 JS 拉回。
- 普通页面硬刷新不再执行 Stage 位移入场；轻量入场只作用于用户点击“下一步”后的无感步骤切换。
- 桌面主内容统一舞台上下留白调整为 40px / 44px，增加呼吸空间，不改变左右宽度和固定底栏。
- 数据库与 Redis 测试失败继续真实映射到对应字段，并取消浏览器原生“请填写此字段”气泡。

## 0.1.35 单表动态安装进度与密码显隐

- 正式安装期间，每一张数据表只有在数据库真实创建成功后才进入安装事件队列，并按顺序逐条显示。
- 进度条会在当前真实进度位置显示“表名 · 数据表创建成功”浮标，建表成功时手柄同步给出轻量反馈。
- 即使服务器在一次轮询间隔内连续完成多张表，浏览器也只回放服务器已经确认的事件，并逐项展示，不生成虚假表名或虚假进度。
- 安装完成页会等待真实安装明细展示完成后再切换，避免 100% 一到就把最后几张表的成功过程直接跳过。
- 数据库、Redis、管理员密码与重复密码统一使用同一套 Installer 常驻小眼睛；浏览器原生 reveal 被隐藏，解决 Edge 点击一次后小眼睛消失的问题。

## 0.1.34 既有数据库恢复 / 重装与部署边界

- 生产环境网站运行目录继续固定为 `public/`；Nginx / OpenResty 使用 `try_files $uri $uri/ /index.php?$query_string;` 统一交给 `public/index.php`。
- 正式发布包不再携带根目录 `nginx.htaccess`。Nginx 不会自动读取 `.htaccess`，面板伪静态规则应直接配置在站点中；`public/.htaccess` 仅供 Apache 使用。
- Installer 数据库探测不再输出整串已有表名；只显示数据库类型、服务端版本、字符集、排序规则、同前缀表数量与已识别的 AqTide 版本。
- 当本机 `aq-config.php` / `install.lock` 已丢失，但数据库能通过 `settings + migrations + installation_id + installed_version` 验证为 AqTide 时，可选择“升级 / 恢复现有站点”，保留数据并只执行缺失 Migration。
- “重新安装”只对已经验证为 AqTide 的同前缀数据开放，并要求明确勾选确认；未知同前缀表永远不会由 Installer 自动删除。
- 正式安装进度增加真实任务明细，Migration 会回传本次创建的数据表，让页面展示服务器当前实际执行到哪一步。

### 1Panel / OpenResty 推荐配置

网站根目录仍为站点目录，**运行目录设置为 `/public`**。伪静态使用：

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

不要把 `install/`、`source/`、`storage/` 直接设为 Web Root；外部请求只应进入 `public/index.php`。

## 0.1.33 Installer OpenResty 404 双路径兜底

- 修复部分 1Panel / OpenResty 站点可以打开 `/install/`，但正式安装 `POST /install/setup` 未进入 front controller 而直接返回 OpenResty 404 的问题。
- 保留 `/install/setup`、`/install/progress`、`/install/cleanup` 作为规范无扩展名动作路由；仅当服务器明确返回 HTTP 404/405 时，前端自动退回真实存在的 `/index.php?__aq_install=...` 白名单桥接。
- `public/index.php` 只接受 `setup / progress / cleanup` 三个固定桥接动作，并继续分流到根目录 Installer 私有实现；不会公开 `install/*.php` 物理文件。
- 进度轮询一旦确认需要桥接，后续 600ms 轮询直接使用桥接地址，避免持续制造 404 请求；事务令牌仍只通过请求头传递，不进入 URL。
- 增加 HTTP 路由与 OpenResty 回归测试，覆盖 setup/progress 物理前端桥接与安装后硬锁。


## 0.1.32 Installer 管理员密码区视觉与重复逻辑收口

- 修复移动端密码输入框同时出现浏览器原生“小眼睛”和 Installer 自定义“显示/隐藏”按钮导致重叠的问题。
- 删除 Installer 自定义密码显隐按钮、对应 JavaScript、运行时文案和无用 CSS；数据库、Redis、管理员密码统一使用浏览器原生 `password` 控件能力，不再维护两套同功能逻辑。
- 管理员密码强度从大块卡片收紧为单行“密码强度 + 四段轨道 + 当前等级”，输入前隐藏，固定只预留 18px，避免空密码时出现大块空白。
- 强度颜色继续保持红 → 橙红 → 浅蓝 → 粉蓝，二次密码确认与服务器独立校验不变。
- 新增回归规则，禁止后续重新引入 `data-toggle-password` / `input-action` / 第二套密码显示脚本。



## 0.1.31 Installer 管理员表单与真实进度体验

- 管理员用户名改为 1-64 个 Unicode 字符，支持单个中文字符；参考 Discuz 的成熟边界拒绝控制字符与 `% , * " < > & '` 等高风险分隔符。
- 管理员密码增加二次确认字段；服务器在保存站点配置时再次校验两次密码完全一致，确认值不会进入复核页或长期保存。
- 密码强度组件默认隐藏，首次输入后才显现；使用固定预留槽避免显现时把后续页面内容向下顶。
- 四档密码强度颜色按“红 → 橙红 → 浅蓝 → 粉蓝”变化，并保留 8-128 字符服务器硬边界。
- 正式安装百分比移动到进度条上方居中，进度条下方增加“程序正在安装，很快就好啦！”提示，并保留真实任务状态文本。
- 正式安装视觉百分比仍以服务器真实任务节点为上限；前端只用 `requestAnimationFrame` 在已确认区间内平滑补间，整体节奏由慢到快，绝不自行跑过服务器真实进度。
- 移动端、触控设备与 `prefers-reduced-motion` 均保留响应式与性能降级。


## 0.1.30 管理后台基础

- `/admin` 从占位入口升级为真实管理后台：支持管理员登录、安全退出与 Dashboard。
- 后台认证统一经过 User Module，不在 Admin 内重复查询 `users` 表；管理员角色与账号状态会在受保护请求中重新确认。
- 登录接入统一 Session、CSRF、Session ID 轮换、空闲/绝对超时，以及基于共享 Cache 的跨 PHP-FPM Worker 限流。
- Dashboard 只展示真实可检测状态：用户数量、数据库、缓存、PHP、OPcache、Redis、Swoole、Imagick、Storage、磁盘空间与 Installer 安全状态。
- 后台采用独立 Vue Admin；源码位于 `admin/`，生产构建产物固定进入 `public/static/admin/`，PHP 只负责 Admin API、权限、会话与 SPA 壳。
- Core Cache 增加原子 `increment()`；FileCache 使用文件锁，RedisCache 使用原子操作，为登录限流和后续计数能力提供统一基础。
- 修复 Module `src/` 自动加载边界与 AqTpl 条件表达式变量识别问题，并加入后台认证回归测试。

## 0.1.29 OpenResty Installer 无扩展名动作路由

- 修复 `public/` 作为 Web Root 时，OpenResty/Nginx 的 PHP 正则 location 抢占 `/install/*.php` 公开动作 URL 的问题。
- Installer 公开动作统一改为 `POST /install/setup`、`GET /install/progress`、`POST /install/cleanup`，全部先进入 `public/index.php`，再分流到根目录 Installer 私有实现文件。
- 安装失败反馈增加 HTTP 状态与有限服务器响应摘要，便于定位 404、422、502 等真实服务器问题。

## 0.1.28 Installer 私有进度轮询

- 正式安装不再依赖 OpenResty/FastCGI 即时转发 NDJSON；改为主安装 POST 与私有进度轮询两条独立通道。
- 安装任务开始后释放 PHP Session 锁，浏览器约每 600ms 读取一次服务器真实任务节点，1%–100% 仍由数据库探测、Migration、设置、管理员和配置激活等真实工作推进。
- 主连接中断时不会立即误判失败，浏览器继续读取服务器状态；PHP 致命错误也会留下明确错误态。
- 进度事务令牌与 Installer Session 绑定，并通过请求头发送，不进入 URL、History 或访问日志。

## 0.1.27 Installer 统一可视舞台

- Installer 标准步骤统一使用同一套桌面外壳：最大宽度 1340px、最大高度 960px，并随真实视口安全收缩；不再只有环境检测页单独放大。
- 许可、环境检测、数据库、站点/管理员、复核、安装中与完成页统一使用最大 1080px 内容舞台，步骤切换时外壳宽高和内容密度保持一致。
- 标准内容区统一扩大上下/左右可视空间，优先在 1080P / 2K 一次显示更多字段和卡片；只有真实内容超过剩余高度时才使用内部滚动。
- 环境检测继续保留紧凑卡片间距与底栏错误提示，但不再拥有独立外壳尺寸，避免单页特例逐渐形成多套 CSS。
- 短屏桌面统一按 `100svh` 收缩，底部操作栏继续固定；移动端和真实触控设备保持原有单列稳定渲染。
- 新增 `tests/installer-unified-stage.php`，禁止后续重新给某一个步骤单独设置外壳宽高。

## 0.1.18 Installer 安装许可说明

- 根目录 `LICENSE` 从开发阶段两行占位说明扩展为完整安装许可与使用说明，Installer 许可页直接读取同一份文件，不维护第二套协议正文。
- 协议按“当前许可范围 → 数据与运营责任 → 源码/品牌边界 → 安装与安全 → 数据迁移 → 扩展/AEC → 隐私与外部服务 → 供应链安全 → 风险说明 → 升级与安装确认”组织。
- 当前 0.1.x 仍明确标记为开发验证阶段，不擅自写死尚未冻结的最终商业授权、收费、品牌保留或再发布方案。
- 明确 Installer 的 10 秒/滚动机制只负责确认阅读状态，**不会自动接受协议**；最终仍必须由用户点击“同意并继续”。
- Installer Smoke Test 增加许可正文长度、关键章节和“阅读不等于同意”规则检查，防止后续又退回空协议或占位文本。

## 推荐运行环境

- PHP 8.2 或更高版本。
- 主数据库支持 MySQL、MariaDB、PostgreSQL；Installer 会根据服务器已安装的 PDO 驱动开放对应选项。
- 必需扩展：PDO、OpenSSL、Mbstring、JSON、Fileinfo；数据库至少需要 PDO_MySQL 或 PDO_PGSQL 其中之一。
- 推荐：OPcache；可选：Redis、GD 或 Imagick。

## 部署

推荐将 Web Root 指向 `public/`，这样 `source/`、`modules/`、`config/`、`storage/`、`vendor/` 与 `aq-config.php` 默认不会被浏览器直接访问。

1. 上传源码。
2. 将站点 Web Root 指向 `public/`。
3. 浏览器访问站点，未安装时进入 Installer。
4. 欢迎页开始安装，阅读并接受许可说明。
5. 通过环境检测后先选择 MySQL / PostgreSQL / MariaDB 主数据库，可选 Redis 缓存，再填写连接、站点和管理员信息。
6. 安装完成后生成 `aq-config.php`。
7. 确认首页运行正常后删除根目录 `install/`。

## 重要边界

- `aq-config.php` 是站点实例配置，升级永不覆盖。
- `install/` 只负责首次安装；后续升级由 Core Update 体系处理。
- 正常运行静态资源统一放在 `public/static/`。
- AqTpl 源 View 虽然使用 `.php` 后缀，但禁止原生 PHP 标签，只允许 HTML + AqTpl 语法。
- 用户持久文件位于 `storage/uploads/` 与 `storage/private/`。
- 开发包与正式包由同一源码构建；正式包不包含 `docs/`、`tests/`、`tools/`、`.agent-skills/` 等开发内容。



## 0.1.15 Installer 全局可读性

- Installer 不再用 8px～11px 的极小文字压缩页面；正文、辅助说明、卡片标题、环境检测项、按钮、底栏和数据库配置统一提升字号层级。
- 输入框、按钮与语言选择器同步提高控件高度，桌面端更易读；手机输入框继续保持 16px，避免聚焦时浏览器自动缩放。
- 大屏空间不足时由 Installer 内容区自然滚动，不再通过缩小字体换取“全部塞进一屏”。
- 修复表单内 `name="action"` 覆盖 `form.action` DOM 属性导致 History URL 出现 `/[object HTMLInputElement]?step=...` 的问题。

## 0.1.14 Installer 欢迎页布局

- 欢迎页的 PHP / AqTide / OS 运行信息现在属于欢迎主卡自身，不再固定在浏览器视口底部。
- 大屏下主卡与运行信息作为完整视觉组整体居中，避免无意义的大面积纵向空白。
- 移动端继续使用稳定型静态玻璃降级，不改变既有触控设备刷新与输入稳定策略。

## 0.1.12 数据平台基础

- 数据库：MySQL / MariaDB / PostgreSQL 继续通过统一 Adapter 与 Transfer 工作，新增版本化 Migration 记录。
- 统一身份：建立外部应用注册和外部身份映射基础，后续 OAuth2/OIDC/SSO 在此之上实现。
- 数据交换：建立 Connector 注册边界，后续 Discuz/UCenter、WordPress 等导入器不会污染 Core。
- 数据订阅：新增 Topic + Outbox 持久化，为 Search、AI 索引和外部同步准备统一链路。

详细功能变化请查看 `updata-log.md`。


## 0.1.13 AqTideEC 客户端

AqTide 0.1.13 开始接入独立的 **AqTideEC（AEC）扩展中心协议**：

- `StoreClient` 读取 AEC 目录和兼容更新元数据；正式源必须 HTTPS，本地 `localhost/.test` 可使用 HTTP。
- `PackageInstaller` 下载后必须再次校验 SHA-256、AEC Key ID 和 Ed25519 签名，不能因为包来自官方中心就跳过本地验证。
- 安装前再次检查 ZIP 路径穿越、符号链接、保留系统路径和二进制制品。
- 0.1.13 第一阶段只开放 `plugin` 与 `theme` 的本地安装；AqUnit/Preset/Language/Connector 先由 AEC 协议发现，不提前创建未冻结的本地目录。
- AEC 地址、公钥和 Key ID 放在实例 `aq-config.php` 的 `extension_center` 节点，正式发行源码不硬编码任何官方域名。

CLI：

```bash
php bin/aqtide extension:center:status
php bin/aqtide extension:center:search --q=forum --type=plugin
php bin/aqtide extension:center:install --slug=forum-tools
```
