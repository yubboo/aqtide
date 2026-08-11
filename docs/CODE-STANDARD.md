# AqTide 代码规范

> 项目目录、文件粒度、静态资源归口、关联文件注释等硬规则以 `docs/DEVELOPMENT-RULES.md` 为最高开发基线；本文件补充语言级编码规范。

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

## AqTpl

- 源文件扩展名为 `.php`，但禁止 `<?php` 与 `<?=`。
- 使用 `{view xxx}` 做独立 View 调用，使用 `{embedview xxx}` 做编译期内嵌。
- `view/embedview` 均不传参数，继承安全 View Context。
- `{$value}` 默认转义；`|safe` 仅对 `SafeHtml` 生效。
- 禁止动态 View 路径、数据库、文件系统、Container、`aq-config.php`。

## JavaScript

- 使用严格模式或 ES Module 明确作用域，禁止把业务变量无规则挂到全局。
- 需要全局能力时统一挂载 `window.AqTide`。
- DOM 输入与服务端返回值都按不可信数据处理。
- 正式业务脚本文件头写中文主要职责与直接关联路径。
- 主要功能区块使用中文“开始/结束”注释。
- 同一页面/功能优先维护一套脚本；禁止为几个小交互不断新增碎片 JS 文件。

## CSS

- 官方公共样式统一放 `public/static/css/`，脚本统一放 `public/static/js/`，图片统一放 `public/static/image/`。
- 主题不重新创建第二套正常运行时 static；Installer 只使用自身可删除的 `install/static/`。
- 选择器避免过度嵌套，不依赖脆弱 DOM 层级。
- 正式业务样式文件头写中文主要职责与直接关联路径。
- 主要样式区域使用中文“开始/结束”注释。
- 禁止把一个功能拆成大量只有几行的 CSS 文件；真正需要拆分时使用同前缀文件名。

## 目录规则

新增文件前先回答：

1. 属于 Core、App、Function、i18n、Module、Extension、Storage 还是 Public？
2. 能否复用已有能力？
3. 删除这个模块后，该文件是否应该一起删除？
4. 是否会破坏正式包/开发包边界？
5. 是否真的需要新文件/新目录，还是现有同职责文件可以承载？
6. 如果需要拆分，拆出的文件是否仍然相邻、同前缀、容易找到？

禁止为了“看起来模块化”制造目录层级，也禁止一个大型功能无限平铺。完整规则见 `docs/DEVELOPMENT-RULES.md`。
