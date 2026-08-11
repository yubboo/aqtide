# AqTide 0.1.5 代码审核结果

## 本轮范围

- Installer 欢迎页产品化布局与三语言介绍文案。
- 欢迎页桌面 / 平板 / 手机响应式规则。
- 产品版本统一升级到 0.1.5。
- UI 静态审核新增欢迎页结构检查。

## 自动审核

构建前执行 `php tools/audit.php`，要求以下项目全部通过：

- 源码规范。
- i18n 三语言结构与 Key 一致性。
- AqTpl 全量编译。
- Installer 非数据库 Smoke Test。
- UI 设计工程检查。
- Application Smoke Test。
- AqTpl 安全测试。

## 人工检查重点

- 欢迎页只有“开始安装”一个主 CTA，不重复展示安装步骤。
- 产品介绍使用 i18n，不写死简体中文业务文案。
- 欢迎页 Hover 仅在精确指针设备启用。
- 动效仍尊重 `prefers-reduced-motion`。
- 本轮不修改数据库安装、许可门槛与正式安装安全逻辑。
