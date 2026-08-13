<!-- 文件说明：AqTide 0.1.27 正式安装实时进度。 -->
# AqTide 0.1.27 正式安装实时进度

本版本将正式安装阶段从“单次长 Fetch + 满宽无限活动条”改为服务器真实任务节点驱动的 1%–100% 进度流。

## 设计原则

- 百分比只由服务器已完成的真实任务节点产生，前端不使用计时器伪造安装完成度。
- 1% 表示安装事务已启动；100% 只在数据库初始化、install.lock、aq-config.php 和完成态全部成功后发送。
- Core/Module Migration 每完成一个迁移单元都会通过可选回调报告当前/总数。
- 响应使用 `application/x-ndjson`，并发送 `X-Accel-Buffering: no`，以便 OpenResty/Nginx 尽可能即时把任务节点转发给浏览器。
- 浏览器只接受单调递增百分比；错误、超时或响应提前结束都会进入明确错误态，不会无限显示“正在安装”。
- 最终安装 POST 仍只允许 `/install/setup-config.php`，CSRF、同源校验、全局 flock、重复安装硬锁和 no-clobber 配置发布全部保留。

## 任务节点

正式事务按真实节点推进：全局安装锁 → 许可/环境复核 → 参数校验 → 数据库复验 → 临时配置准备 → 数据库连接 → Redis 复验（可选） → Core/Module Migration → 站点设置 → 管理员 → install.lock → aq-config.php → 完成态。

## 兼容降级

若代理层仍缓冲分块响应，浏览器可能一次性收到多个已完成节点，但最终仍会获得明确的 complete/error 事件，不再依赖无限活动条判断安装是否结束。
