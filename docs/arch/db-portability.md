<!-- 文件说明：AqTide 0.1.11 数据库适配与跨库迁移。 -->
# AqTide 0.1.11 数据库适配与跨库迁移

## 当前支持范围

AqTide 主数据库支持：

- MySQL（PDO MySQL）
- MariaDB（PDO MySQL 协议，保留独立 driver 标识）
- PostgreSQL（PDO PostgreSQL）

Redis 是可选缓存服务，不属于主数据库，也不参与业务关系数据迁移。

## 运行时适配

`source/core/database/Adapter.php` 是统一驱动适配层，负责：

- 驱动识别与默认端口；
- PDO 扩展要求；
- DSN 与真实连接；
- 表 / 字段元数据探测；
- 标识符引用；
- 行数统计；
- PostgreSQL Sequence 修正。

`source/core/database/Database.php` 不再自行拼接各驱动 DSN，而是通过 `Adapter` 建立连接。因此安装时 `aq-config.php` 选择哪个主数据库，运行期就使用哪个适配器。

## Schema 适配

Core 与 Module 继续只维护一份逻辑 Schema。`Schema.php` / `Migration.php` 根据目标 driver 生成实际 DDL：

- MySQL / MariaDB：直接执行当前 InnoDB / utf8mb4 DDL；
- PostgreSQL：转换 AUTO_INCREMENT、unsigned、datetime、普通 KEY、反引号等当前 0.1.x 使用的 SQL 子集。

因此数据库差异集中在 Core，不允许业务模块维护三套建表文件。

## 已安装站点跨数据库迁移

`source/core/database/Transfer.php` 提供真实数据迁移能力：

1. 连接当前源数据库和目标数据库；
2. 在目标数据库执行同一套 Core / Module Migration；
3. 按相同逻辑表名匹配源表和目标表；
4. 流式读取源数据并保留原 ID 写入目标数据库；
5. 每张表核对行数；
6. 对源 / 目标数据计算稳定 SHA-256 内容摘要并再次核对；
7. PostgreSQL 显式主键写入后自动修正 sequence；
8. 全部验证通过后，调用方才允许切换 `aq-config.php`。

如果目标数据库已经包含数据，不会直接覆盖。只有当目标表行数和内容摘要都与源数据库完全一致时，才视为“已经迁移完成”，允许后续安全激活配置。

## CLI 切换示例

推荐先把目标数据库创建为空库，然后执行：

```bash
AQTIDE_DB_PASSWORD='目标数据库密码' php bin/aqtide database:migrate \
  --driver=mysql \
  --host=127.0.0.1 \
  --port=3306 \
  --database=aqtide_mysql \
  --username=aqtide \
  --prefix=aq_
```

这一步会迁移并验证数据，但不会修改当前站点配置。

确认目标数据库无误后，可对同一目标再次执行并增加：

```bash
--activate
```

第二次执行会先核对目标数据与当前源数据库是否完全一致，不会重复插入；验证通过后才原子更新 `aq-config.php`。

旧配置会备份到：

```text
storage/private/database-switch/
```

因此 PostgreSQL → MySQL、MySQL → PostgreSQL、MariaDB → PostgreSQL 等受支持组合在 Core 层拥有同一条迁移路径。

## 当前边界

0.1.11 已建立 Core 迁移能力与 CLI 入口，但后台“数据库迁移向导”尚未开发。后续后台 UI 必须调用同一 `Transfer` 服务，不能另写一套搬库逻辑。

对于未来第三方插件自建数据表：目标数据库必须先通过插件 Schema 创建对应表，否则 Transfer 会中止，而不是静默跳过造成数据丢失。
