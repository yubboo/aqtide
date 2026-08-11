# AqTide 0.1.1 Installer UI 审核

本次 Installer 重构按开发工作区 `.agent-skills/emil-design-eng/` 中的 AqTide 适配规则执行。该资料仅存在于开发包，不进入正式发行包。

| Before | After | Why |
| --- | --- | --- |
| 单一白色 Panel + 顶部标题 | 固定尺寸 Installer Shell + 左侧步骤导航 + 右侧内容区 | 让一次性安装流程拥有稳定空间结构，步骤位置不会随着内容变化跳动 |
| 页面底部固定在浏览器窗口 | 操作区固定在 Installer Shell 底部 | 上一步/下一步位置一致，不被环境检测内容长度影响 |
| 环境检测仅少量分类 | 8 类检测 + 概览卡片 + 默认只展开运行环境 | 信息足够完整，同时避免第一次打开就被大量文件列表淹没 |
| 数据库参数直接提交安装 | 单独“测试连接”并返回真实服务器信息 | 在真正写表前确认账号、主机、数据库、字符集与表前缀状态 |
| `transition` 基本缺失或无统一规则 | 只对明确属性做 140-160ms transition | 保持即时反馈，不使用 `transition: all` |
| 按钮只有静态 Hover | `:active { transform: scale(.97) }` | 点击时给出轻微即时反馈，不引入冗长动画 |
| 未定义 reduced-motion | 增加 `prefers-reduced-motion` | 尊重系统减少动态效果设置 |
| Hover 默认对所有设备生效 | Hover 只在 `(hover: hover) and (pointer: fine)` 下启用 | 避免触摸设备出现粘滞 Hover |
| 成功/失败主要依赖颜色 | 状态圆点、图标、文字三重反馈 | 可访问性更好，不要求用户仅通过颜色理解状态 |
| 表单错误后需要重新填写 | 非敏感字段通过 Installer Session 暂存 | 降低重复输入成本，同时不暂存数据库/管理员密码 |
