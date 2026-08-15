<!-- 文件说明：AqTide 代码规范。 -->
# AqTide 代码规范

> 项目目录、文件粒度、静态资源归口、关联文件注释等硬规则以 `docs/rules/development.md` 为最高开发基线；本文件补充语言级编码规范。

## PHP

- PHP 文件默认使用 `declare(strict_types=1);`。
- 使用 Namespace；Core 与 Module 遵守既定依赖方向。
- 类名 PascalCase，方法/变量 camelCase，配置 Key 使用 snake_case 或既定点分路径。
- 数据库使用 PDO 预处理；Controller 不直接堆 SQL。
- 不使用 `eval()`、变量变量、动态 include、反序列化不可信对象。
- 公共 API 必须有职责注释；复杂流程必须使用中文“开始/结束”成对注释。
- 正式业务关键文件的文件头必须写“主要职责”和直接“关联文件”路径；路径移动后同步维护。
- 同一功能优先聚合；一个文件能清楚完成时不机械拆分。需要伴随拆分时保持同前缀、相邻，可在确有必要时使用 `One / Two / Three` 连续命名。
- 错误消息面向用户时走 i18n；内部异常不得包含数据库密码等敏感值。
- Installer 是独立原生 PHP 模板，不属于 AqTpl；允许使用 `<?= ... ?>` 作为 `<?php echo ...; ?>` 的标准简写，但禁止使用依赖 `short_open_tag` 的 `<? ... ?>`。安全边界取决于输出上下文编码，不取决于 echo 语法本身。
- Installer 语言文件使用单层扁平 Key，并分别显式定义 `$clang / $checklang / $dblang`；入口一次 `require` 后，模板与后端直接索引。三个文件同时 `return` 同一数组以兼容 Core i18n / 审核器；禁止二次语言加载 helper。动态用户/数据库/网络数据仍必须按输出上下文显式转义。
- 官方 PHP/HTML 模板禁止 `<style>`、内联 `style`、无 `src` 的业务 `<script>` 与 `onclick/onchange/...` 事件属性；CSS/JS 必须使用既定外部静态文件。服务端已知首屏状态使用 class / `data-*`，不要把 CSS 变量塞进内联 style。

## 扩展 i18n

- `source/i18n/` 只保存随 AqTide 核心发布的官方语言数据。
- 插件语言资源放 `extensions/plugins/{id}/i18n/{locale}/`，主题语言资源放 `extensions/themes/{id}/i18n/{locale}/`。
- 扩展自身携带、升级和删除自己的语言包；不得把第三方语言文件复制进核心目录。
- 语言读取、缓存、fallback 与来源命名空间由 Core I18n 统一提供；插件/主题不得另起第二套加载器。

## AqTpl

- 源文件扩展名为 `.php`，但禁止 `<?php` 与 `<?=`。
- 使用 `{view xxx}` 做独立 View 调用，使用 `{embedview xxx}` 做编译期内嵌。
- 使用 `{unit common/xxx}` 调用主题 `units/common/xxx.php` 组件模板；Unit 在编译期展开，继承当前安全 View Context，并支持嵌套但必须通过编译器统一检查循环和路径边界。
- `view/embedview/unit` 均不传参数，继承安全 View Context；循环统一使用 `{loop ...}`，`{each ...}` 仅作为旧模板兼容别名。
- `{$value}` 默认转义；`|safe` 仅对 `SafeHtml` 生效。
- 禁止动态 View/Unit 路径、原生 PHP、数据库、文件系统、Container、`aq-config.php` 和任意运行时代码执行。
- 主题模板允许使用 HTML + AqTpl；CSS、JavaScript、图片和字体必须放主题自己的 `static/` 能力目录。业务数据和权限结果由 App/Module 组装进 Context，模板只负责输出和交互标记。

## JavaScript

- 使用严格模式或 ES Module 明确作用域，禁止把业务变量无规则挂到全局。
- 需要全局能力时统一挂载 `window.AqTide`。
- DOM 输入与服务端返回值都按不可信数据处理。
- 正式业务脚本文件头写中文主要职责与直接关联路径。
- 主要功能区块使用中文“开始/结束”注释。
- 同一页面/功能优先维护一套脚本；禁止为几个小交互不断新增碎片 JS 文件。
- 首屏可由服务器确定的状态不得在 JS 初始化阶段二次补写几何位置；外部 JS 只处理用户触发或服务器无法预知的运行时变化。修复问题不得通过删除已验收交互/动画代替根因修复。

## CSS

- 系统级前台 / Core 公共样式统一放 `public/static/css/`；主题 CSS、JavaScript、图片和字体源文件必须分别放入 `extensions/themes/{id}/static/css/`、`static/js/`、`static/images/`、`static/fonts/`，主题编译缓存必须放入 `storage/cache/theme/css/`；独立 Vue Admin 的生产构建产物固定放 `public/static/admin/`。
- 默认主题描述文件使用 `default_*.json`，其中 `default` 固定、`*` 可自定义，标准示例为 `default_aqtide.json`；主题描述文件禁止使用通用 `manifest.json`。AEC 扩展包根目录的 `manifest.json` 属于独立安装包格式，不受本条影响。
- 主题自己的 `static/` 是主题资源归属，不是系统公共静态资源的第二套实现；Installer 只使用自身可删除的 `install/static/`。
- 选择器避免过度嵌套，不依赖脆弱 DOM 层级。
- 正式业务样式文件头写中文主要职责与直接关联路径。
- 主要样式区域使用中文“开始/结束”注释。
- 禁止把一个功能拆成大量只有几行的 CSS 文件；真正需要拆分时使用同前缀文件名。
- CSS 规则必须在外部样式文件中维护；禁止在模板内写 `<style>` 或 `style="..."` 临时覆盖。能修改原选择器就修改原选择器，禁止在文件末尾追加第二套同职责覆盖规则。

## 目录规则

新增文件前先回答：

1. 属于 Core、App、Function、i18n、Module、Extension、Storage 还是 Public？
2. 能否复用已有能力？
3. 删除这个模块后，该文件是否应该一起删除？
4. 是否会破坏正式包/开发包边界？
5. 是否真的需要新文件/新目录，还是现有同职责文件可以承载？
6. 如果需要拆分，拆出的文件是否仍然相邻、同前缀、容易找到？

禁止为了“看起来模块化”制造目录层级，也禁止一个大型功能无限平铺。完整规则见 `docs/rules/development.md`。
