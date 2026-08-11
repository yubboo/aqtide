# AqTide 0.1.9 代码审核结果

审核日期：2026-08-10

| 审核项 | 结果 | 说明 |
| --- | --- | --- |
| 源码规范 | PASS | PHP / CSS / JS 基础规范与中文边界注释通过 |
| i18n 一致性 | PASS | 59 个语言文件结构一致 |
| AqTpl 编译 | PASS | 25 个 View 编译通过 |
| Installer Smoke Test | PASS | 非数据库安装流程基础测试通过 |
| UI 设计工程 | PASS | 动画、玻璃、移动端刷新稳定规则通过 |
| Application Smoke | PASS | Application 最小运行链路通过 |
| AqTpl 安全 | PASS | 默认转义与模板安全边界通过 |

## 本版本专项

- Android / Chromium 移动宽度下禁止 Installer 一级外壳继续执行实时 `backdrop-filter`。
- 手机端使用静态玻璃材质，桌面端保留真实毛砂玻璃。
- 手机欢迎页重新约束横向宽度、标题换行、卡片尺寸和安全区。
- Viewport 已启用 `viewport-fit=cover`。
- 手机端 Installer Root 不再进行整页 opacity 合成。
