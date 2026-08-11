# AqTide 0.1.7 Installer UI 审核

本次审核以用户上传的 `aqtide-main.zip` 为基线，只对 Installer 视觉层进行增强，不回退用户新增文件或按钮视觉。

| Before | After | Why |
| --- | --- | --- |
| 欢迎页使用大面积高饱和蓝 / 紫 / 青 / 粉背景 | 欢迎页与其他步骤统一为白色画布，仅保留低饱和环境光 | 统一安装流程视觉，不让欢迎页像独立宣传页 |
| `.welcome-shell` 只有 `blur(8px)` | 一级玻璃统一为 `blur(34px)` + `saturate(1.58)` | 强化真正的毛砂模糊，而不是只靠透明背景模拟玻璃 |
| 毛玻璃只集中在欢迎页 | 协议、检测画廊、配置卡片、进度、Header/Footer、输入框统一使用玻璃体系 | 让 Installer 整体形成一致视觉语言 |
| 多个卡片仍是纯白不透明背景 | 二级卡片改为半透明白层 + 24px backdrop blur + 内高光 | 让背景环境光能够真实透过并被模糊 |
| 不支持 backdrop-filter 时缺少统一策略 | 增加 `@supports not (...)` 高不透明白色降级 | 保证旧浏览器可读性与安装可用性 |
| 根页面灰色背景与欢迎页彩色背景不一致 | 根页面、欢迎页、正式向导统一白色画布 | 保持安装步骤切换无感、减少色彩跳变 |

## 动效检查

- 未新增 `transition: all`。
- 未新增常规 `ease-in`。
- 保留 `prefers-reduced-motion`。
- 保留按钮精确按压反馈与 Installer 无感切换。
- 毛玻璃主要使用静态 `backdrop-filter`，没有增加高频 JavaScript 动画。
