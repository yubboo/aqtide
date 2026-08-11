# AqTide 0.1.21 审核记录

## 变更范围

- 删除 Installer 顶部阶段圆点，收敛为单一当前位置手柄。
- 进度动画改为仅向前播放；回退和完成度下降静态落位。
- 删除许可解锁路径中的重复进度刷新。
- 协议正文使用弹性布局填满 Installer 可用内容高度。

## 安全边界

本版本仅调整 Installer 表现层与前端状态反馈，不改变 0.1.17+ 的 `aq-config.php + install.lock + 数据库标记` 重复安装硬锁、`setup-config.php` 最终原生 POST、CSRF、数据库已有表阻断与 no-clobber 配置发布逻辑。顶部轨道仍不参与服务器端授权与安装判断。

## 回归要求

- 模板/CSS 不得重新加入 `install-progress__milestones`。
- JavaScript 必须保持 `target > current` 才允许进度动画。
- 刷新、返回、字段删除导致的完成度下降不得使用反向补间。
- `.stage--license` 必须填充内容区，`.license-document` 必须可弹性扩展。

最终结果以 `php tools/audit.php` 为准。

## 最终结果

- 源码规范：PASS
- i18n 一致性（59 文件）：PASS
- AqTpl 编译（25 Views）：PASS
- Installer Smoke：PASS
- Installer 许可显式确认：PASS
- Installer 单一轨道与单向动画：PASS
- Installer HTTP 路由：PASS
- Installer 重复安装硬锁：PASS
- 数据库可移植性：PASS
- 数据平台基础：PASS
- AEC 扩展中心客户端：PASS
- UI 设计工程：PASS
- Application Smoke：PASS
- AqTpl Security：PASS
- 正式包边界：PASS
- 正式包版本：0.1.21
