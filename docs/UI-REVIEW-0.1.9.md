# AqTide 0.1.9 Installer UI 审核

| Before | After | Why |
| --- | --- | --- |
| 手机端继续执行大尺寸 `backdrop-filter` | `<=980px` 使用静态玻璃材质，桌面保留真实 Blur | 避免 Android Chromium 刷新后出现合成层丢失 |
| 手机欢迎页仍继承较大的桌面标题与空间比例 | `<=700px` 独立收紧字号、内边距、卡片尺寸 | 防止标题和内容横向裁切 |
| 仅使用传统 `100vh` | 移动端使用 `100svh` | 避免浏览器地址栏/底部栏改变可视高度后布局错位 |
| 未处理刘海/浏览器安全区域 | 接入 `env(safe-area-inset-*)` | 保证语言选择、Header、Footer 不贴系统 UI |
| 无感切换 Root 在手机仍参与 opacity 合成 | 手机 Root 固定 `opacity:1`、关闭 Root transition | 减少整页合成和刷新丢层风险 |
| Viewport 未声明 `viewport-fit` | 使用 `viewport-fit=cover` | 为移动安全区布局提供可靠基础 |
