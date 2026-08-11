# AqTide 0.1.6 Installer UI 审核

## 目标

本版重点不是增加视觉元素，而是消除安装步骤之间的整页刷新感。Installer 在支持现代浏览器能力时使用原生 Fetch / DOMParser / History API 更新根视图，同时保留服务器端完整表单作为降级路径。

| Before | After | Why |
| --- | --- | --- |
| 每一步 `location` 整页跳转 | Fetch 获取服务器 HTML，仅替换 `data-installer-root` | 避免白闪、CSS/JS 重载和整体布局重新出现 |
| 语言切换整页刷新 | 使用同一无感导航并 `replaceState` | 不制造多余历史记录，视觉保持连续 |
| 下一步进度从服务端上一阶段固定值开始 | 客户端读取当前实际进度再动画到目标 | 前进、返回都保持连续，不出现错误方向的进度动画 |
| 网络失败可能让用户重复点击安装 | POST 失败不自动重放 | 防止数据库初始化请求重复执行 |
| 页面切换依赖脚本重新执行 | Runtime 改为纯 JSON 节点，换页后重新初始化局部交互 | 让脚本生命周期清晰，减少重复绑定 |

## 动效规则

- 根视图切换只动画 `opacity` 与 `transform`。
- 默认 180ms `--aq-ease-out`，属于偶发步骤切换，不阻塞操作。
- `prefers-reduced-motion` 继续通过全局规则把切换压缩到近乎即时。
- 不使用 `transition: all`，不新增第三方动画库。
