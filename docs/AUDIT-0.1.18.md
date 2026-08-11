# AqTide 0.1.18 审核记录

## 本版本重点

- Installer 许可正文不再是占位文本，根目录 `LICENSE` 是唯一正文来源。
- 当前许可明确处于开发验证阶段，不提前承诺尚未冻结的最终商业授权。
- 许可覆盖站点数据、安装锁、升级、备份、数据库迁移、AqTideEC、第三方扩展、外部服务与供应链安全边界。
- 阅读门槛与接受动作分离：滚动/倒计时仅开放按钮，不等于自动同意。
- Installer Smoke Test 对许可正文长度与关键章节做回归检查。

## 自动审核结果

执行：

```bash
php tools/audit.php
```

结果：

- 源码规范：PASS
- i18n 一致性：PASS（59 个语言文件）
- AqTpl 编译：PASS（25 个 View）
- Installer Smoke Test：PASS
- Installer HTTP 路由：PASS
- Installer 重复安装硬锁：PASS
- 数据库可移植性：PASS
- 数据平台基础：PASS
- AEC 扩展中心客户端：PASS
- UI 设计工程：PASS
- Application Smoke：PASS
- AqTpl 安全测试：PASS

## 正式包边界

`tools/build-release.php` 使用白名单构建 `/mnt/data/AqTide-0.1.18-release`。

`tools/check-release-boundary.php`：PASS。

正式包版本读取：`0.1.18`。

## 许可文本说明

0.1.18 的协议结构参考成熟社区软件“用户须知 / 许可范围 / 约束 / 风险与免责声明 / 第三方扩展”的覆盖思路，但正文为 AqTide 自有表述。当前仍属于开发验证阶段说明，最终商业授权与法律文本上线前应再进行正式法律审阅。
