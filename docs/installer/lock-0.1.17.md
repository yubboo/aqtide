<!-- 文件说明：AqTide 0.1.17 Installer 配置隔离与重复安装硬锁。 -->
# AqTide 0.1.17 Installer 配置隔离与重复安装硬锁

## 目标

Installer 只负责首次安装。任何已安装状态都不允许通过 Query、Session、步骤号或无感导航重新进入写入流程。

## 三层安装状态保护

1. `aq-config.php`：实例配置存在即视为已配置，`/install/` 无条件退出。
2. `storage/private/install.lock`：独立安装锁。即使实例配置意外丢失，也进入恢复状态而不是重新安装。
3. 数据库安装标记：`settings` 写入 `system.installation_id`、`system.installed_at`、`system.installed_version`；既有表前缀检测继续阻止覆盖已有数据库。

## setup-config 隔离

最终安装表单只允许原生 POST 到 `/install/setup-config.php`。

`setup-config.php` 自己先检查 `aq-config.php` 与 `install.lock`，随后 `install/index.php` 在真正执行写操作前再次检查，形成独立的配置写入边界。

## 原子顺序

1. 生成临时 `aq-config.php`。
2. 生成临时 `install.lock`。
3. 初始化数据库与管理员。
4. 以 no-clobber 方式安全激活 `install.lock`（目标已存在时绝不覆盖）。
5. 校验锁与临时配置的 `installation_id` 一致。
6. 以 no-clobber 方式安全激活 `aq-config.php`（目标已存在时绝不覆盖）。
7. 清理 Installer Session。
8. HTTP `303` 返回 `/`。

如果第 6 步失败，`install.lock` 仍然存在，系统进入恢复态，禁止再次安装覆盖已经初始化的数据。最终发布优先使用同目录 hard link 的原子 no-clobber 语义；不支持时退回独占创建（`x` 模式），任何冲突都失败关闭。

## 安装后

- `/install/`、`/install/setup-config.php` 和 `/install/*` 不存在任何 Session/Query 例外通道。
- 主入口会退出 Installer 命名空间；Installer 静态资源也停止公开。
- 仍建议确认站点正常后物理删除根目录 `install/`。
