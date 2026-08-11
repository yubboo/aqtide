# AqTide 0.1.33 审核记录

## 本次目标

修复真实 1Panel / OpenResty 环境中 `/install/` 可打开，但 `/install/setup` 被 Web Server 直接返回 404，正式安装停在 1% 的路由兼容问题。

## 设计边界

- 规范公开动作继续是 `/install/setup`、`/install/progress`、`/install/cleanup`。
- 只有明确 HTTP 404/405 才启用 `/index.php?__aq_install=...` 物理 front-controller 兜底。
- bridge 参数只能映射 `setup / progress / cleanup` 三个固定动作，不能映射任意文件。
- 根目录 `install/*.php` 仍然不作为浏览器公开动作 URL。
- CSRF、同源校验、Session、事务令牌、全局 flock、aq-config.php/install.lock 硬锁均保持原边界。
- progress 事务令牌继续通过 `X-AqTide-Install-Transaction` 请求头发送，不进入 bridge URL。

## 回归重点

- PHP HTTP 路由测试覆盖 `/index.php?__aq_install=setup` 与 progress。
- OpenResty 静态审核要求规范路由与物理 bridge 同时存在。
- 前端只在 404/405 时回退，避免 422/409/5xx 等真实业务/服务器错误被错误重试。
- bridge 一旦成功，进度轮询复用 bridge，避免每 600ms 先产生一次无效 404。
