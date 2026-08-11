# AqTide 0.1.10 Installer UI 审核

| Before | After | Why |
|---|---|---|
| 数据库、站点、管理员全部一次性堆在同一长表单 | 先显示 MySQL / PostgreSQL / MariaDB / Redis 四张数据服务卡，再进入连接配置 | 降低第一次看到配置页的信息负担 |
| 手机“桌面版网站”继续按桌面双列表单渲染 | 真实触控设备强制单列表单，数据库卡片保持 2 列 | 不以 viewport 假设输入设备 |
| 数据库 Host / Port 与其他字段比例拥挤 | 连接区独立分组，并在非触控桌面保留合理两列 | 更容易扫描与填写 |
| Redis 与主数据库概念容易混淆 | Redis 卡明确标记“可选”，不参与主数据库单选组 | 避免用户把 Redis 误认为关系数据库 |
| 移动桌面模式可能因 Blur / contain 重绘丢层 | 触控设备关闭实时大 Blur、Root opacity 合成、form paint containment | 优先保证输入稳定和刷新稳定 |
