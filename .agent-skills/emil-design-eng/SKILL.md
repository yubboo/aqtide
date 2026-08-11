---
name: emil-design-eng-aqtide
description: AqTide 本地 UI 设计工程适配规则，来源于 emilkowalski/skills 的 emil-design-eng。
source: https://github.com/emilkowalski/skills
source_commit: 9075d1724a831411ab5cf138dd9b5cd406ffc2e2
license: MIT
---

# AqTide UI 设计工程适配规则

> 本文件是 AqTide 开发工作区的本地适配说明，不进入正式发行包。
> 上游思想来源：Emil Kowalski `emil-design-eng` skill。

## 设计原则

- 默认状态必须已经足够好，避免依赖大量可配置项弥补糟糕默认值。
- 高频操作优先即时反馈，不为了“好看”增加等待时间。
- 动画必须解释状态、空间关系或反馈，不能只因为“看起来酷”。
- UI 进入/离开优先使用强 `ease-out`，常规 UI 动效通常控制在 300ms 内。
- 禁止 `transition: all`，只声明实际需要变化的属性。
- 按钮等可点击控件提供轻微 `:active` 缩放反馈，推荐约 `scale(.97)`。
- 禁止从 `scale(0)` 出现；需要缩放时从接近 1 的比例开始并配合透明度。
- 高频动态 UI 优先 CSS transition，避免容易被重复触发打断的 keyframes。
- 只对 `transform`、`opacity` 等廉价属性做常规动画，避免动画布局属性。
- hover 动画只对支持精确指针的设备启用。
- 必须支持 `prefers-reduced-motion`。
- 界面细节、边界状态、错误反馈和键盘可用性与视觉本身同等重要。

## AqTide Installer 专项

- 安装程序属于一次性低频流程，可以有少量状态过渡，但不能喧宾夺主。
- 页面切换不做长动画；内容进入采用极轻的透明度/位移反馈即可。
- 底部操作区固定，主按钮位置在不同步骤保持稳定。
- 数据库测试必须给出明确的进行中、成功、失败三种反馈。
- 检测结果使用清晰状态图标与文字，不只依赖颜色。
- 表单默认值、错误信息、帮助文本必须能让第一次安装的人直接理解。
- 视觉采用克制、精确、轻边框与轻阴影，不使用装饰性渐变。

## UI 审核格式

UI 审核使用 `Before / After / Why` 三列表格，逐项说明修改原因。
