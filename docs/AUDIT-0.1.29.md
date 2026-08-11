# AqTide 0.1.29 审核记录

本版修复 1Panel / OpenResty / Nginx 在 `public/` Web Root 模式下对 Installer `.php` 公开动作 URL 的抢占问题。

## 关键边界

- 正式安装公开写入口：`POST /install/setup`。
- 正式安装进度只读入口：`GET /install/progress`，仍要求 Installer Session + 192-bit 随机事务令牌。
- 安装后自删除入口：`POST /install/cleanup`。
- 三个入口均由 `public/index.php` 分流到根目录 `install/*.php` 私有实现文件；不要求将根目录 Installer 物理 PHP 暴露到 Web Root。
- `aq-config.php`、`install.lock`、CSRF、同源检查、全局安装锁和 no-clobber 发布规则保持不变。
- 前端安装失败时会显示真实 HTTP 状态和有限服务器响应摘要，便于判断 404/502/422 等问题。

## 自动审核

`php tools/audit.php` 全部通过，其中新增：

- Installer OpenResty/Nginx 无扩展名动作路由检查。
- Installer HTTP 路由检查已覆盖 `/install/setup`、`/install/progress`。
