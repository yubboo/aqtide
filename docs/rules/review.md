<!-- 文件说明：AqTide 代码审核规范。 -->
# AqTide 代码审核规范

每次合入代码必须完成以下审核。

## 第一阶段：边界审核

- [ ] 新增文件/目录符合 `docs/rules/development.md`，没有为了方便绕开既定能力边界。
- [ ] 同一功能相关代码尽量相邻，没有无意义跨目录散落。
- [ ] 一个文件能清楚完成的职责没有机械拆成大量微文件；确需拆分时同前缀、相邻、关系明确。
- [ ] 没有新增 App / Core / 官方 Module 私有 static/assets/css/js 目录。

- [ ] Core 没有新增具体业务依赖。
- [ ] Module 没有复制 Core 已有基础设施。
- [ ] Theme 没有 PHP 执行、数据库与敏感 Context。
- [ ] Installer 没有变成 Updater。
- [ ] `aq-config.php` 没有进入发布覆盖列表。

## 第二阶段：安全审核

- [ ] SQL 使用预处理或受控 Schema。
- [ ] HTML 输出默认转义。
- [ ] 文件路径经过目录边界校验。
- [ ] CSRF、权限、上传、Cookie 等相关改动有对应验证。
- [ ] 日志不包含密码、Token、安全 Key。

## 第三阶段：性能审核

- [ ] 没有在正常请求无条件扫描整个源码树。
- [ ] AqTpl 缓存依赖与失效规则正确。
- [ ] 缓存只保存可重建数据，不混入站点永久数据。
- [ ] 新功能没有重复加载大文件或重复初始化连接。

## 第四阶段：可维护性审核

- [ ] 本次需求之外、已经验收正常的行为保持不变，没有“顺手重写”。
- [ ] 修改前已明确“允许改动项 / 冻结项”，并对照最近已验收基线复核；没有为了修一个 Bug 删除已有动画、交互或状态功能。
- [ ] 修改前已搜索同职责 CSS / JS / PHP，没有新增第二套实现或补丁叠补丁。
- [ ] 能修改主规则时没有通过文件末尾重复选择器、`!important` 或第二个事件监听器强行覆盖。
- [ ] 首屏可由服务器确定的状态已通过 class / `data-*` 等 CSP 兼容状态直接输出，硬刷新不依赖 JS 位移/补间到真实位置。
- [ ] 官方模板不存在 `<style>`、内联 `style`、无 `src` 的业务 `<script>`、`onclick/onchange/...`；CSS/JS 均走既定外链文件。
- [ ] 本次如果修复的是回归问题，已经新增对应自动回归检查。
- [ ] 关键 PHP / JS / CSS 文件头写明主要职责与直接关联文件路径。
- [ ] 关联路径真实存在，文件移动后已同步更新注释。
- [ ] 少量文件可平铺，大功能没有无限平铺；小功能没有过度目录化。
- [ ] 同一基础能力没有出现第二套实现。
- [ ] Installer 可见文案继续使用 `source/i18n/{locale}/install/`，没有新增 `install/languages/` 等第二套语言目录，也没有把语言包文案重新硬编码进模板/JS。
- [ ] Installer 语言文件分别直接定义 `$clang / $checklang / $dblang`，入口一次 `require` 后模板与后端直接索引；没有恢复 `aq_install_language()`、`aq_install_text()`、嵌套 Key 或逐标签 helper 套娃；动态数据与 HTML 之外的上下文仍使用对应专用编码。
- [ ] 第三方插件/主题语言包位于各自 `extensions/.../i18n/{locale}/`，没有写入 `source/i18n/`，也没有私建独立语言加载/回退机制。
- [ ] Installer 顶部阶段进度保持 0.1.44 冻结基线：普通步骤仅顶部一条；`data-progress + 外部 CSS` 决定首屏真实位置；粒子/扫光/Thumb 呼吸未被误删；硬刷新 JS 不二次改写几何位置。
- [ ] 中文注释说明职责与关键流程。
- [ ] “开始/结束”注释成对。
- [ ] 文件名与目录名能直接解释用途。
- [ ] 默认主题描述文件符合 `default_*.json`：`default` 未被替换，`*` 为明确可读的自定义名称，未恢复主题级 `manifest.json`；AEC 包根目录的 `manifest.json` 仍按独立安装包规则检查。
- [ ] 主题模板归属 `extensions/themes/{id}/` 根目录，CSS、JS、图片、字体分别归属 `extensions/themes/{id}/static/{css,js,images,fonts}/`，未错误放入 `public/static/`。
- [ ] 主题 CSS 编译缓存位于 `storage/cache/theme/css/`，未出现 `data/cache/` 或把运行缓存提交为正式源码。
- [ ] 主题公共变量集中在 `static/css/common/`，业务 CSS 未重复定义同一职责的全局变量；后台变量修改走 Settings Service / 数据库并触发缓存失效重编译。
- [ ] Vue Admin 仍只使用 `/admin/` 与 `/public/static/admin/`，没有与前台主题 CSS 混用。
- [ ] 系统官方模板、主题同名覆盖、父主题回退顺序和 AqTpl 编译依赖均有对应验证。
- [ ] 主题迁移完成后旧 `manifest.json`、`views/` / `fragments/`、旧 CSS 入口和兼容 fallback 已从运行代码与正式包移除；没有新旧两套格式并行读取。
- [ ] 完成后已检查实际 diff；没有与本次需求无关的文件、重复选择器、重复事件监听或整块重写。
- [ ] 更新了版本记录；若仅修改开发规范/审核门槛且不改变产品行为，必须在开发者版本记录中明确注明“产品版本不变”。
- [ ] 运行 `php tools/check-architecture.php` 通过。
- [ ] 运行 `php tools/audit.php` 全部通过。

审核结论必须记录：通过 / 需修改 / 拒绝，并注明涉及文件。
