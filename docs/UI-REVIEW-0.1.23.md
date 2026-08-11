# AqTide 0.1.24 UI Review

## 目标

许可倒计时只承担阅读提示，不让用户误以为“时间流逝 = 安装任务完成”；同时降低 Installer 常驻动画和高频输入带来的渲染成本。

| Before | After | Why |
|---|---|---|
| 10 秒倒计时每秒重新计算许可阶段目标，Fill/Thumb 跟着推进 | 阅读中固定轨道位置；倒计时只改文字，阅读完成/勾选确认才推进 | 安装轨道表达真实状态，不表达时间流逝 |
| 表单每次 `input` 立即计算进度并读取 `getComputedStyle()` | `requestAnimationFrame` 合帧，当前位置读内存/`data-progress` | 减少高频 Style Recalc 与 DOM 写入 |
| 后台标签页持续跑粒子、扫光和手柄呼吸 | 页面隐藏时 `animation-play-state: paused` | 避免安装页长期后台占用合成线程 |
| 触控设备仍保留两层粒子 + 扫光 | 触控只保留一层降频粒子 | 兼顾玻璃/粒子质感与移动 GPU 稳定性 |

## 视觉原则

- 倒计时变化不移动顶部轨道。
- 真实阶段状态发生变化时才允许向前推进。
- 刷新、回退、完成度降低仍静态落位，不倒放。
- `prefers-reduced-motion` 继续优先于所有动画。
