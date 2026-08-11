# AqTide 0.1.22 UI Review

## 目标

修复 Installer 欢迎页在真实手机浏览器中出现标题“一字一行”、品牌与正文被压入极窄列的问题，并统一响应式职责。

| Before | After | Why |
|---|---|---|
| `welcome-shell` 使用 Grid，移动端只把显式列改成一列，但 `welcome-copy / welcome-overview` 仍被旧规则固定在同一 `grid-row` | `welcome-shell` 使用 Flex；桌面双栏，窄屏和真实触控设备纵向单列 | 避免 CSS Grid 自动生成隐式第二列，彻底消除手机端极窄列挤压 |
| 欢迎页移动规则分散在基础响应式、0.1.9 稳定修复、0.1.14 Runtime 修复等多处 | 欢迎页尺寸/方向统一收口到 0.1.22 Flex/Grid 响应式段 | 减少相同选择器跨版本覆盖导致的不可预测结果 |
| 手机“桌面版网站”可能绕过 `max-width` 媒体查询 | `.is-touch-device .welcome-shell` 无条件纵向 Flex | 以真实触控能力兜底，不依赖浏览器伪装的 viewport |
| 卡片列数靠各处固定规则 | 能力卡使用 `auto-fit + minmax`，窄屏所有主要卡片 Grid 收敛为单列 | 卡片由 Grid 管列，主页面由 Flex 管方向，职责清晰 |

## 响应式原则

- 页面主舞台：Flex。
- 组件/卡片集合：Grid。
- 所有弹性/网格子项必须允许 `min-width: 0`。
- `<= 980px` 进入单列；真实触控设备即使开启“桌面版网站”也进入单列。
- `<= 700px` 收紧边距、按钮纵向排列、卡片单列。
- 手机继续关闭大面积实时 `backdrop-filter`，不回退 0.1.9 的稳定性修复。
