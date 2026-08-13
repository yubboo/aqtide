<!-- 文件说明：AqTide 0.1.24 Installer 性能与安全审计。 -->
# AqTide 0.1.24 Installer 性能与安全审计

## 性能收口

- 许可 10 秒倒计时只修改倒计时文本，不再计算或写入顶部轨道位置。
- 浏览器完整刷新静态落位；顶部轨道只允许真实阶段前进时做短过渡，回退/状态降低禁止反向补间。
- 数据库连接测试不再重复刷新顶部轨道；表单高频状态统一通过 `requestAnimationFrame` 合帧。
- 页面进入后台标签页后暂停持续粒子/扫光/手柄动画；触控设备减少粒子层和扫光层。
- 最终安装事务轨道不伪造百分比，只做活动状态表达；Reduced Motion 下完全关闭持续动画。
- 毛玻璃继续遵守一级真实 Blur、二级材质模拟的预算；二次确认 Modal 只新增一层短时 backdrop blur。

## 安全边界

- 安装入口继续由 `aq-config.php`、`storage/private/install.lock` 和数据库前缀/安装状态共同保护。
- 最终安装只允许 POST `/install/setup-config.php`，并重复验证同源、CSRF、许可、环境、分步 Session 状态和全局执行锁。
- Installer Session 使用 strict mode、only cookies、HttpOnly、SameSite=Strict，Cookie Path 限制 `/install/`。
- 响应启用严格 CSP、`frame-ancestors 'none'`、X-Frame-Options DENY、no-referrer、nosniff、Permissions Policy 与 no-store。
- 数据库/Redis/管理员密码只保存在服务端 Session；复核页和最终安装 hidden form 均不输出密码。
- 正式写库前再次从 Session 重建配置、验证站点字段、真实探测数据库并检测同前缀表。
- 全局 `flock` 阻止不同 Session 并发执行安装；`aq-config.php` 与 `install.lock` 使用 no-clobber 发布，目标存在即失败。
- 安装完成立即清除 Session 中数据库/Redis/管理员密码，只保留 30 分钟内的一次性 install/ 清理凭据。
- `/install/cleanup.php` 只接受 POST，并验证 CSRF、同源、配置+安装锁、installation_id、真实目录边界及 symlink；只允许删除当前物理 `install/`。

## 未伪造的测试结论

自动审核覆盖静态安全边界、HTTP 路由、Session/CSRF 设计、Installer 工作流、UI 结构和 PHP/JS 语法。当前执行环境不代表用户真实 MySQL/PostgreSQL/Redis 服务，因此真实数据库安装 E2E 仍以用户服务器测试结果为准。
