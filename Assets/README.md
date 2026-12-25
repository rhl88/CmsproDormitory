# Assets · 宿舍管理静态资源

本目录用于存放宿舍管理应用的静态资源，按开发文档约定与 `Config`、`Controllers`、`Views` 同级。

- `icons/`：应用自定义图标（SVG）。官方图标库已有的图标优先使用 Layui / FontAwesome 图标类，不重复创建。
- 应用入口图标仍为根目录 `icon.svg`（供 `GET /api/app/cmspro.dormitory/icon` 使用）。
- 导出安装包时 `Assets/` 会随应用一并分发（`.exportignore` 未排除本目录）。