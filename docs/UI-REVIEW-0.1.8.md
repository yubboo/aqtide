# AqTide 0.1.8 Installer UI 审核

| Before | After | Why |
| --- | --- | --- |
| 主按钮为大面积蓝色渐变块 | 主按钮改为半透明白色玻璃，淡蓝 / 蓝粉只作为折射层 | 与 Installer 的玻璃视觉统一，同时降低蓝色块的突兀感 |
| Hover 时主按钮重新变成实心蓝 | Hover 继续保持玻璃，仅增强边缘、文字与投影 | 交互反馈明确但不破坏材质一致性 |
| 欢迎、协议、检测、配置层层使用 20~34px backdrop blur | 真实 blur 只保留一级外壳，二级表面用透明层和内高光 | 嵌套 backdrop-filter 是 Windows Chromium 卡顿高风险来源 |
| 大型环境光元素使用 `filter: blur()` | 环境光改为静态 radial-gradient | 避免大面积模糊纹理反复重绘 |
| 三层粒子永久运行 | 保留近景 / 中景两层，关闭远景层并降低频率 | 保持动态感，同时削减持续合成开销 |
| Root 切换使用 opacity + translateY | 只保留 90ms 轻微 opacity | 大面积玻璃树不再随步骤切换整体做 transform 合成 |

## 动效检查

- 未使用 `transition: all`。
- 主按钮保持 `scale(.97)` 按压反馈。
- 动态进度仍只使用 transform / opacity 等合成友好属性。
- `prefers-reduced-motion` 继续生效。
- 玻璃强度通过透明层、边缘高光和材质层次维持，不再单纯依赖高 Blur 半径。
