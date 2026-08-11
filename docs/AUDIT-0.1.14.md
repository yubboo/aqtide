# AqTide 0.1.14 审核目标

本版本针对 Installer 欢迎页在大屏下 Runtime 悬空到底部的问题进行布局修复。

## 重点检查

- `.welcome-runtime` 必须位于 `.welcome-shell` 内部。
- 桌面端 Runtime 不得再使用视口级 `absolute + bottom` 定位。
- 欢迎页主卡继续整体居中。
- <=980px 与触控设备现有静态玻璃降级必须保留。
- Installer 其他步骤、数据库配置、AEC 客户端和正式包边界不得回归。

## 自动审核

执行：

```bash
php tools/audit.php
```

正式包另执行：

```bash
php tools/check-release-boundary.php ../AqTide-0.1.14-release
```
