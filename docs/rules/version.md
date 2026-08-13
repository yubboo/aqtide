<!-- 文件说明：AqTide 版本号、双包命名、版本日志同步的唯一规则。 -->
# AqTide 版本与双包发布规则

## 1. 版本递增

AqTide 使用每 100 个补丁版本推进一个大阶段的项目规则：

```text
0.1.0
0.1.1
...
0.1.99
0.1.100
0.2.0
0.2.1
...
0.2.100
0.3.0
```

规则：

- `0.1.0` 是该阶段起点。
- `0.1.1 ~ 0.1.100` 连续递增，**不得因为数字两位/三位就跳版本**。
- 完成 `0.1.100` 后，下一个版本是 `0.2.0`。
- 同理 `0.2.100 -> 0.3.0`，以此类推。
- 禁止把 `0.1.99` 直接跳成 `0.2.0`。

## 2. 每个版本必须同时产出两个包

开发包：

```text
AqTide-{version}-dev.zip
```

正式部署包：

```text
AqTide-{version}-release.zip
```

例如：

```text
AqTide-0.1.54-dev.zip
AqTide-0.1.54-release.zip
```

两个包必须来自**同一份开发源码**，禁止维护两套代码。

## 3. 日志要求

每一个版本必须更新：

- `/updata-log.md`：用户/站长可读，开发包与正式包都包含；记录新增功能、优化、修复 Bug、升级注意事项。
- `/updata-log-dev.md`：仅开发包；记录具体改动文件、路径、核心实现、测试方式和技术决策。
- `/bug.md`：仅开发包；遇到真实 Bug 时记录现象、根因、修复方法、相关文件、回归测试，后续修同类问题必须先查。
- `/docs/history/dev-log.md`：长期开发版本历史，可保留更完整的阶段记录。

## 4. 版本号同步位置

版本升级时至少检查：

- `/config/config_global.php`
- Installer 版本 fallback
- Console / API / Admin 中的版本 fallback
- `/README.md`
- `/LICENSE`
- Vue Admin `package.json` / lockfile
- `/updata-log.md`
- `/updata-log-dev.md`
- `/docs/history/dev-log.md`
- 当期 `/docs/history/audit/{version}.md`

Module / Theme / Package 兼容版本只有真实变化时才同步，不为了改数字制造无意义 diff。
