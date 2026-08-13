# AqTide 0.1.40 审核记录

日期：2026-08-11

## 本次冻结基线

- 以 0.1.39 为 Installer 行为基线。
- 普通步骤只保留顶部唯一阶段进度；正式安装页继续保留独立真实事务进度和逐表事件。
- 刷新首屏不得出现 Stage 位移或顶部进度回跑。
- 数据库 / Redis 字段级错误反馈、密码常驻小眼睛、最外层 50px 桌面留白均保持不变。

## 本次允许改动

1. 只优化协议页阅读状态展示：删除旧整行状态盒，将倒计时移到协议正文右上角。
2. 顶部品牌区新增轻量“安装向导”提示。
3. 协议页可见文案和正文收口到 `source/i18n/{locale}/install/lang_install.php`。
4. 许可显式确认服务器错误使用当前 locale 文案。
5. 把 Installer i18n 既定目录写入开发规则和自动架构检查。

## 明确未改动

- 顶部阶段轨道计算与刷新落位。
- 正式安装 1%-100% 真实事务进度。
- Migration 逐表创建事件与安装明细。
- 数据库 / Redis 探测与字段错误映射。
- 管理员密码显隐与强度逻辑。
- Installer 最外层与内容舞台间距。

## 自动审核

执行：`php tools/audit.php`

最终结果：全部通过。

## 重点回归门槛

- `install/template/page.php` 不得重新直接读取根目录 `LICENSE` 作为协议页显示源。
- 不得恢复 `.license-status` 整行状态盒。
- 倒计时只能更新右上角文字，不得驱动顶部阶段轨道。
- Installer 不得新增 `install/languages/`、`install/lang/` 或 `install/i18n/` 第二套语言目录。
- `zh-CN / zh-TW / en-US` Installer 语言 Key 必须保持一致。
