# AqTide Vue 管理后台

这是 AqTide 唯一的 Vue 管理后台开发工程；它与前台主题完全隔离。

## 目录职责

```text
admin/
├── src/api/          同源后台 API 客户端
├── src/assets/       后台样式与静态源码
├── src/components/   可复用界面组件
├── src/config/       PHP 后台壳注入的运行配置
├── src/layouts/      后台整体布局
├── src/router/       路由表与路由守卫
├── src/stores/       会话和权限状态
└── src/views/        登录、Dashboard、设置等页面
```

## 本地开发

```bash
cd admin
npm install
```

在 `admin/.env.local` 中设置本地 PHP 站点，例如：

```dotenv
VITE_API_PROXY_TARGET=https://aqtide.test
```

然后运行 `npm run dev`。该文件只用于本地代理，不会进入发布包。

## 生产构建

```bash
cd admin
npm run build
```

产物固定写入 `../public/static/admin/`。服务器只部署这些编译后的静态文件；无需、也不应部署 `admin/node_modules/` 或开发源码目录。
