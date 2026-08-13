# AqTide Fonts

> 文件说明：AqTide 部署时随项目发布的公共字体资源；浏览器从项目静态目录加载，不依赖开发电脑已安装字体。

## 分类

- `alibaba/`：阿里 Iconfont 彩色图标字体包，包含 CSS、`woff2`、`woff`、`ttf`。升级时直接覆盖本目录的对应文件。
- `fontawesome/`：FontAwesome 图标字体包，包含字体文件与 `fontawesome.css`。
- `pixel-lcd-7/`：Pixel LCD7 数码字体包，包含字体文件与 `pixel-lcd-7.css`。

## 页面调用

生产环境 Web Root 必须指向项目的 `public/` 目录；页面按需加载公共样式入口：

```html
<link rel="stylesheet" href="/static/css/fonts/fonts.css">
```

Installer 已使用该公共入口。不要依赖 Windows 已安装字体，也不要把新字体散放到本目录根部。
