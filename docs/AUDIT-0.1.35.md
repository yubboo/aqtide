# AqTide 0.1.35 审核记录

## 本版本目标

- 正式安装过程必须逐张显示服务器已经真实创建成功的数据表，禁止把一批表一次性渲染成“伪动态”。
- 每张表成功时，正式安装进度条提供与当前真实百分比绑定的成功反馈。
- Edge / Chromium 管理员密码显隐控件必须保持常驻且只有一套实现。

## 关键边界

- 单表事件只在 PDO SQL 执行成功且数据库元数据确认新表实际出现后产生。
- 前端逐条动画只回放服务器已经确认的事件；动画不自行新增表名、不自行推进服务器未确认的百分比。
- 服务器完成 100% 后，如浏览器仍有已确认事件尚未逐条展示，完成页延迟到活动队列清空后再切换。
- 普通 Application / Console Migration 未传单表回调时，不承担 Installer 专用逐语句元数据查询成本。
- 密码显隐统一为 `data-password-toggle`；旧 `input-action` / `data-toggle-password` 实现继续禁止进入源码。

## 主要文件

- `source/core/database/Migration.php`：真实单表创建检测。
- `install/include/database.php`：向 Installer 转发单表事件。
- `install/index.php`：序列化真实任务与单表百分比。
- `install/template/page.php`：单表浮标、常驻密码小眼睛。
- `install/static/install.js`：任务队列逐条回放与完成等待。
- `install/static/install.css`：单表成功反馈和密码按钮视觉。
- `tests/installer-transaction-progress.php`、`tests/installer-ux-polish.php`：回归边界。
