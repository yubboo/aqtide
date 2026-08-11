# AqTide 0.1.28 审核记录

重点检查 Installer 正式安装从 NDJSON 流式响应迁移到私有轮询进度后的兼容性与安全边界。

- 正式安装写入口仍唯一为 `/install/setup-config.php`。
- 进度只读入口为 `/install/progress.php`，必须通过 Session + 随机事务令牌验证。
- 事务令牌不进入 URL。
- 重任务前释放 Session 锁，轮询可以并行执行。
- 1%–100% 仍由真实服务器任务节点驱动。
- 全局执行锁、重复安装硬锁、no-clobber 配置发布、CSRF、同源检查继续保留。
- 真实 MySQL / PostgreSQL / OpenResty E2E 仍需用户服务器验证，不虚报通过。
