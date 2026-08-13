<!-- 文件说明：AqTide 0.1.8 Installer 性能审计。 -->
# AqTide 0.1.8 Installer 性能审计

## 结论

0.1.7 的卡顿并非数据库或 PHP 请求本身造成，主要风险来自浏览器渲染层：页面同时存在大量嵌套毛玻璃、多个大面积 Blur 环境光和整体 Root transform 动画。在 Windows Chromium / 集成显卡环境下，这类组合很容易触发大面积离屏纹理、GPU 合成与反复重绘。

## 本次处理

| 高成本实现 | 0.1.8 调整 |
| --- | --- |
| 一级 34px + 二级 24px 的多层 backdrop blur | 一级外壳统一 20px；二级卡片不再重复 backdrop blur |
| 协议、检测卡、检测项、表单、输入框全部独立 backdrop-filter | 改成透明白层 + 内高光 + 边框 + 阴影模拟玻璃 |
| Body / Welcome / Installer 的大型 `filter: blur()` 光斑 | 改为静态 radial-gradient，不再创建大型 Blur 图层 |
| 三层永久粒子流 + 扫光 + 手柄呼吸 | 保留两层粒子，远景层关闭并降低动画频率 |
| 整个 Installer Root 180ms `translateY` + opacity | 改为 90ms 纯 opacity，避免整体玻璃树 transform 合成 |
| 长环境检测内容一直参与布局/绘制 | 增加 containment 与 `content-visibility` |

## 保留的视觉能力

- 欢迎页与安装器一级外壳继续使用真实 `backdrop-filter`。
- 白色毛玻璃、内高光、低饱和环境光与玻璃边框继续保留。
- 安装总进度继续保留淡蓝 → 浅蓝 → 蓝 → 蓝粉渐变、动态粒子和白色手柄呼吸。
- Reduced Motion 模式继续关闭持续动态效果。

## 后续原则

新增 Installer UI 时，优先使用静态透明表面、边框和内高光。只有真正需要透过背景形成空间层级的一级浮层才允许新增 backdrop-filter；禁止为了“更玻璃”给每张卡片重复套 Blur。
