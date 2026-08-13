<!-- 文件说明：AqTide 写代码前必须检查的四大编程原则；适用于人工开发、AI/Agent、代码评审。 -->
# AqTide 四大编程原则

> 这四条是**写代码之前**必须先做的设计检查，不是写完后的宣传口号。
> 它们与 AqTide 的轻量模块化单体、清晰目录边界、性能和安全目标一起执行。

参考：
- Frontend Fundamentals Code Quality：<https://frontend-fundamentals.com/code-quality/zh-hans/code/start.html>
- 四大编程原则（博客园）：<https://www.cnblogs.com/daydreamer-fs/p/16611299.html>

## 1. 避免重复（DRY）

相同或高度相似的逻辑不要复制粘贴多份。先确认项目是否已有同职责 Core / Service / Helper / Module 能力，再决定是否抽取。

AqTide 的执行方式：

- Database、Cache、Session、CSRF、Security、i18n、Settings、Permission、Logger 等基础设施只能有一套主实现。
- 两处代码只是“看起来相似”但变化原因不同，不为了 DRY 强行抽成一个万能类。
- 抽取以后必须让调用方更简单；如果为了复用反而引入大量参数和分支，应重新评估边界。

## 2. 单一职责（SRP）

一个类、模块或文件应有清楚的主要职责和变化原因。

**单一职责不等于无限拆文件。** AqTide 禁止把一个完整功能机械拆成 Controller / DTO / Validator / Handler / Factory 五六个小文件，只为了“看起来专业”。

判断标准：

- 同一功能、同一数据、同一生命周期、通常一起修改的代码，优先聚合。
- 当其中一部分拥有独立业务意义、独立安全边界、独立生命周期或可以独立测试/替换时，再拆开。
- 拆开后文件名应让维护者一眼知道区别。

例如许可证能力：

```text
License.php           主入口 / 公共流程
LicenseGrant.php      授权
LicenseRevoke.php     撤销授权
```

如果确实属于同一连续实现、短语义名反而变得很长，可以使用：

```text
License.php
LicenseOne.php
LicenseTwo.php
```

`One / Two / Three` 只允许作为同一能力的连续伴随文件，不得把互不相关的逻辑塞在一起。

## 3. 高内聚、低耦合

相似、共同变化的东西放在一起；不同职责通过稳定边界连接。

- 一个模块内部把自己的能力做完整，不让调用方了解内部文件布局。
- Core 不认识 Forum / Blog / AI；Module 依赖 Core，不反向侵入。
- Theme 只表现；Admin 只编排；Public API 只暴露稳定契约。
- 修改一个模块时，不应因为内部文件路径或数据库细节导致其他模块一起改。
- 跨模块优先 Service / Contract / Event / Hook，不读取别人的内部文件。

## 4. 开闭原则（OCP）

稳定核心尽量**对扩展开放、对随意修改关闭**。

AqTide 的执行方式：

- 新业务优先通过 Module、Plugin、Theme、Settings、Capability、Event、Hook 扩展，而不是改 Core 大量已有代码。
- 不是“永远不能修改旧代码”；修 Bug、消除错误抽象、修安全问题时必须修改根因。
- 已验收稳定功能属于冻结基线，新需求默认最小改动，不顺手重写无关代码。
- 扩展机制本身如果不够，应完善公共接口，而不是每个页面私自打补丁。

## 开工前四问

每次写代码前先回答：

1. 这段逻辑项目里是不是已经有一份？
2. 这个文件的职责能不能一句话说清？是否被拆得过细或塞得过多？
3. 修改它会不会迫使无关模块一起修改？
4. 这个需求能否通过现有扩展边界完成，而不是侵入稳定核心？

四问答不清楚，先不要写代码。
