# AqTide 0.1.20 审核记录

## 变更范围

- Installer 许可页重复说明收敛到根目录 `LICENSE`。
- 顶部固定百分比进度改成真实阶段轨道。
- 修复浏览器完整刷新时进度从左侧重新播放的问题。
- 增加许可阅读、环境检测、站点配置的实时完成度计算。
- 增加阶段里程碑 UI 与回归测试。

## 安全边界

本版本未改变 0.1.17+ 的重复安装硬锁、`setup-config.php` 独立最终提交、CSRF、`aq-config.php`/`install.lock` no-clobber、数据库已有表阻断等安全流程。顶部进度仅为用户反馈，不参与服务器端权限或安装状态判断。

## 测试说明

`tests/installer-progress.php` 专门阻止以下回归：

- 重新引入固定 8/24/52/78 阶段映射；
- 重新在 LICENSE 外展示重复许可说明块；
- 整页刷新重新从旧位置补间；
- 移除真实状态计算和数据库测试状态联动。

最终结果以 `php tools/audit.php` 为准。

## 最终结果

- 源码规范：PASS
- i18n 一致性（59 文件）：PASS
- AqTpl 编译（25 Views）：PASS
- Installer Smoke：PASS
- Installer 许可显式确认：PASS
- Installer 真实阶段轨道：PASS
- Installer HTTP 路由：PASS
- Installer 重复安装硬锁：PASS
- 数据库可移植性：PASS
- 数据平台基础：PASS
- AEC 扩展中心客户端：PASS
- UI 设计工程：PASS
- Application Smoke：PASS
- AqTpl Security：PASS
- 正式包边界：PASS
- 正式包 Installer HTTP：200
- 正式包版本：0.1.20
