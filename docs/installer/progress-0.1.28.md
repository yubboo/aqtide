<!-- 文件说明：AqTide 0.1.28 Installer 正式安装进度。 -->
# AqTide 0.1.28 Installer 正式安装进度

0.1.28 不再把 OpenResty/FastCGI 是否即时转发响应作为安装进度的正确性前提。

## 两条独立通道

- `POST /install/setup-config.php`：唯一正式安装写入口，负责真实数据库与配置事务。
- `GET /install/progress.php`：只读进度查询，读取 `storage/temp/installer-progress` 私有状态。

浏览器每 600ms 查询一次真实状态。主 POST 在重任务前释放 PHP Session 锁，因此轮询不会被同一 Session 的长请求阻塞。

## 安全边界

进度读取必须同时具备 Installer Session Cookie 与 192-bit 随机事务令牌。事务令牌通过 `X-AqTide-Install-Transaction` 请求头发送，不放在 URL。进度文件位于 Web Root 外并设置 0600 权限。

事务令牌本身不授予安装权限；正式安装仍要求 CSRF、同源、许可接受、环境检测、数据库/站点状态、复核确认、速率限制和全局 `flock` 安装锁全部成立。

## 故障恢复

客户端主连接断开后轮询继续工作；PHP 使用 `ignore_user_abort(true)` 尽量完成已经开始的事务。可捕获异常与 PHP 致命错误都会写入进度失败态，避免前端永久卡在某个百分比。
