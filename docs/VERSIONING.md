# AqTide 版本规则

AqTide 当前采用项目自定义递增规则：

```text
0.1.0
0.1.1
...
0.1.99
0.1.100
0.2.0
```

即同一阶段累计到 Patch 100 后推进 Minor。

- `0.1.0`：第一版可运行骨架。
- `0.1.1 ~ 0.1.100`：在冻结的顶层边界内持续完善。
- `0.2.0`：完成首个一百版本周期后的阶段升级。

每个版本必须同步：
1. 根目录 `updata-log.md`；
2. 开发包 `docs/developer-version-log.md`；
3. `config/config_global.php` 内版本号；
4. Module / Theme 兼容信息（如有变化）。
