# AqTide 0.1.19 审核记录

## 本版本重点

- Installer 许可阅读门槛与许可接受动作进一步物理分离。
- 固定底栏增加 `agreement_confirm` Checkbox；未勾选不能提交许可接受。
- `aq_install_accept_license()` 服务端必须验证阅读状态和严格确认值，不能仅依赖 JavaScript 或按钮 disabled。
- LICENSE 明确三段式确认：阅读 → 勾选 → 同意并继续。

## 自动审核

执行：

```bash
php tools/audit.php
```

结果：

- 源码规范：PASS
- i18n 一致性：PASS（59 个语言文件）
- AqTpl 编译：PASS（25 个 View）
- Installer Smoke Test：PASS
- Installer 许可显式确认 HTTP：PASS
- Installer HTTP 路由：PASS
- Installer 重复安装硬锁：PASS
- 数据库可移植性：PASS
- 数据平台基础：PASS
- AEC 扩展中心客户端：PASS
- UI 设计工程：PASS
- Application Smoke：PASS
- AqTpl Security：PASS

## 正式包边界

正式包继续由 `tools/build-release.php` 白名单生成；不包含 `docs/`、`tests/`、`tools/`、`.agent-skills/`、`composer.json`。
