<!-- 文件说明：AqTide 0.1.10 Installer 数据服务说明。 -->
# AqTide 0.1.10 Installer 数据服务说明

## 主数据库

- MySQL：PDO `pdo_mysql`，默认端口 3306。
- MariaDB：PDO `pdo_mysql`，默认端口 3306，运行配置保留 `mariadb` driver 身份。
- PostgreSQL：PDO `pdo_pgsql`，默认端口 5432。

三者只允许选择一个作为 AqTide 主数据库。

## Redis

Redis 是可选缓存服务，不替代主数据库。勾选后 Installer 会额外要求 Redis 地址、端口、逻辑数据库、缓存前缀与可选密码，并在测试连接与正式安装前真实复验。

## PostgreSQL Schema

AqTide 仍由 Core Migration 统一收集 Core / Module Schema。`Schema::compile()` 会把当前 0.1.x 使用的 Schema 子集转换为 PostgreSQL DDL，包括：

- `AUTO_INCREMENT` → `BIGSERIAL`；
- `longtext` → `TEXT`；
- `datetime` → `TIMESTAMP`；
- `UNIQUE KEY` → PostgreSQL UNIQUE Constraint；
- 普通 `KEY` → `CREATE INDEX IF NOT EXISTS`；
- 移除 MySQL Engine / Charset / Collation 尾部声明。

该转换层的目的不是长期堆正则，而是在 0.1.x 保持“一份模块 Schema”边界。后续 Schema 复杂度提升时，应再评估声明式 Schema Builder。
