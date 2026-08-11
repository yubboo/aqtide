# AqTide 0.1.24 审核记录

## 本版本重点

- 许可倒计时不再驱动顶部粒子轨道。
- Installer 高频 UI 更新合帧、后台动画暂停、触控粒子层减少。
- Installer 页面移除内联执行脚本/动态 style，启用严格 CSP。
- Session、CSRF 同源防护、请求大小、动作节流和参数边界加固。
- 最终安装增加跨 Session 全局执行锁，继续叠加 `aq-config.php + install.lock` 重复安装硬锁。

## 自动审核

执行：

```bash
php tools/audit.php
```

通过项目：

- 源码规范
- i18n 一致性（59 个语言文件）
- AqTpl 编译（25 个 View）
- Installer Smoke Test
- Installer 许可显式确认
- Installer 真实阶段轨道
- Installer 响应式布局
- Installer 性能与安全层
- Installer HTTP 路由
- Installer 重复安装硬锁
- 数据库可移植性
- 数据平台基础
- AEC 扩展中心客户端
- UI 设计工程
- Application Smoke
- AqTpl Security

## 边界说明

- 自动测试覆盖代码路径、HTTP 路由、安全响应头结构和并发锁语义。
- 真实 MySQL/PostgreSQL/Redis 的端到端安装仍以用户服务器实测为准。
- CSP/移动 GPU 的最终行为仍需在真实 Chromium/Android 环境观察。
