# AqTide 0.1.22 审核记录

## 本版本重点

- 修复手机欢迎页隐式 Grid 第二列导致的一字一行布局破坏。
- 欢迎主舞台由 Grid 改为 Flex。
- 卡片集合继续使用 Grid，并在窄屏安全降为单列。
- 真实触控设备不依赖 viewport，强制使用单列欢迎布局。
- 清理欢迎页重复移动响应式声明，减少 CSS 覆盖冲突。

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
- Installer HTTP 路由
- Installer 重复安装硬锁
- 数据库可移植性
- 数据平台基础
- AEC 扩展中心客户端
- UI 设计工程
- Application Smoke
- AqTpl Security

## 实机边界

本环境无法模拟用户手机浏览器的完整 UI/GPU 行为，因此最终视觉仍以真实 Android 浏览器测试为准；本版本已通过静态响应式回归和 Installer HTTP 测试。
