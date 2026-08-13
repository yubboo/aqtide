<!-- 文件说明：AqTide 0.1.24 Installer 性能与安全层。 -->
# AqTide 0.1.24 Installer 性能与安全层

## 性能

- 许可倒计时只更新倒计时文本，不再驱动顶部阶段轨道。
- 高频表单输入通过 requestAnimationFrame 合并进度刷新。
- 进度当前位置读取改用内存/`data-progress`，避免 `getComputedStyle()` 强制样式计算。
- 标签页进入后台时暂停粒子、扫光、手柄呼吸动画。
- 真实触控设备减少一层粒子和扫光，降低移动 GPU 合成负担。
- 首屏触控识别拆为同源静态脚本，Installer 页面不再依赖内联可执行脚本。

## 安全

- Installer 响应启用严格 CSP、DENY framing、no-referrer、nosniff、Permissions-Policy。
- Installer Session 启用 strict mode / only cookies / HttpOnly / SameSite=Strict，并将 Cookie Path 限制为 `/install/`。
- 安装成功销毁 Installer Session 与 Cookie。
- POST 请求继续使用 CSRF，并增加 Fetch Metadata / Origin 同源防护。
- 请求体限制 256 KiB，避免异常大表单消耗解析资源。
- 数据库探测、许可动作和最终安装增加 Session 级节流。
- 最终安装增加全局 `flock` 执行锁，防止不同 Session 并发初始化。
- 数据库/Redis/URL/管理员密码增加服务端长度与协议边界。
- 数据库测试必须在许可接受且环境必须项通过后才允许执行。
