# AqTide 0.1.15 Audit

日期：2026-08-10

## 本版本目标

- 修复 Installer 全步骤在 1080P / 2K 桌面环境中正文、检测项、说明、按钮和底栏字号过小的问题。
- 保持固定 Installer 舞台、无感步骤切换、移动端稳定玻璃和固定底栏边界不变。
- 修复实机截图暴露的 `/[object HTMLInputElement]?step=...` History URL 错误。

## 自动审核结果

执行：

```bash
php tools/audit.php
```

结果：

- 源码规范：PASS
- i18n 一致性：PASS（59 个语言文件）
- AqTpl 编译：PASS（25 个 View）
- Installer Smoke Test：PASS
- 数据库可移植性：PASS
- 数据平台基础：PASS
- AEC 扩展中心客户端：PASS
- UI 设计工程：PASS
- Application Smoke：PASS
- AqTpl 安全测试：PASS

## 正式包检查

- 正式包版本：`0.1.15`
- `tools/check-release-boundary.php`：PASS
- 正式包不包含 `docs/`、`tests/`、`tools/`、`.agent-skills/`、`composer.json`
- Installer `/install/?step=1&locale=zh-CN` HTTP Smoke：PASS
- `install/static/install.css` HTTP Smoke：PASS

## UI / DOM 回归约束

- 主要检测信息不再依赖 8px～10px 字号；0.1.15 覆盖层为检测名称 13px、实际值 12px、要求值 11px。
- 桌面输入框为 14px / 44px 高；触控输入继续保持 16px。
- 普通按钮 13px、小按钮 12px。
- 表单导航显式使用 `form.getAttribute('action')`；禁止重新使用会被 `name="action"` named property 覆盖的 `form.action`。

## 真实环境说明

当前自动环境完成结构、HTTP 和静态审核。最终视觉比例仍以用户正在使用的真实 1080P/2K 浏览器实机为准；本版本没有宣称通过该远端服务器上的自动浏览器截图 E2E。
