# AqTide 0.1.13 审核目标

本版本重点验证 AEC 客户端不破坏现有 AqTide Core 边界，并验证签名、配置和安装路径安全。

自动测试必须覆盖：Application 服务注册、Ed25519 正确/错误签名、默认不硬编码 AEC 源、现有 Installer/AqTpl/数据库可移植性回归。

当前自动容器没有 PHP ZipArchive，因此不会声称真实 AEC ZIP 下载→解压→激活 E2E 已通过；该项需要带 Zip 的实际 PHP 环境验证。
