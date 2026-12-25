# 宿舍管理 应用文档

> 应用ID：`cmspro.dormitory` | 文档版本：1.0.0 | 应用版本：1.0.0 | 依赖：PHP ≥ 8.3, CmsPro ≥ 5.0.0

- 官方地址：https://www.cmspro.cn/apps/cmspro.dormitory
- 本应用基于 CMSPRO 运行，请先安装 [CMSPRO](https://www.cmspro.cn/help/2)

## 1. 应用概述

面向员工宿舍、学生宿舍等场景的轻量房源与入住管理应用，覆盖「楼层 → 房型 → 房间 → 人员 → 入住 → 费用 → 物品 → 流水」全链路：

- **宿舍结构**：楼栋管理（楼层列表页「楼栋管理」弹出层增删改查楼栋，楼层表单所属楼栋下拉选择）、楼层（楼栋 + 楼层序号）、房型（单人间 / 双人间 / 四人间等自定义名称与可住人数）、房间（房号、容量、性别限制、租金押金、房态；房间表单双 Tab「房间信息 / 房间物品」，可分类勾选空调、冰箱、洗衣机等物品并与库存、出入库流水联动）
- **人员与入住**：入住人资料（姓名、性别、电话、证件号、单位、紧急联系人）、办理入住 / 退宿、押金状态、房态与在住人数自动联动
- **费用记录**：押金 / 租金 / 水电 / 其他费用登记、收款状态与日期
- **物品台账**：物品分类与档案、仓库库存、入库、调拨到房间、房间处理（退回 / 报修 / 报废 / 丢失）、盘点、出入库流水
- **变动日志**：楼层、房型、房间、人员、入住、费用、物品等模块的增删改与业务动作统一留痕
- **应用设置与开放 API**：4 个配置组（基础 / 入住 / 物品 / H5设置，共 7 个配置项）；Bearer Token 开放 API（前缀 `/api/dormitory`），强制 JSON 响应
- **后台管理**：11 个后台页面（8 个模块列表 + 表单、应用设置、变动日志、出入库记录），按钮级权限与权限码控制
- **H5 移动端**：默认 `/h5/dormitory` 单页应用，支持管理员登录、概览、现场办理入住与新增人员、入住/费用/房间记录查询、退宿与标记已缴；含骨架屏、成功/错误区分 Toast、360px 起四档响应式布局、44px 触控目标与无障碍语义；「应用设置 → H5设置」可配置预览链接、访问模式（路径访问 / 域名绑定）、访问路径与绑定域名
- **WebOS 移动端**：`/admin/cmspro/dormitory/mobile` 复用 H5 单页并接入 WebOS 移动壳（`wm-navbar`、`webos-mobile.css/js`），使用当前后台管理员会话与后台 `api/*` 接口；`manifest.json` 声明 `mobile.support=true` 供 WebOS 移动端应用目录展示；提供移动端概览与费用状态接口

## 2. 目录结构

```
CmsproDormitory/
├── Config/dormitory.php              # 默认配置值
├── Routes/
│   ├── admin.php                     # 后台页面与数据接口路由（含 /mobile 入口与移动端 api）
│   ├── api.php                       # 开放 API 路由（强制 JSON）
│   ├── h5.php                        # H5 移动端单页路由（路径模式，默认 /h5/dormitory）
│   └── home.php                      # H5 域名绑定模式根路径入口
├── Controllers/
│   ├── Admin/                        # 后台控制器（含 BuildingController、MobileController）+ AdminBaseController
│   ├── Api/                          # 开放 API 控制器 + BaseApiController
│   ├── Home/                         # H5 独立域名入口控制器（H5Controller）
│   └── H5/                           # H5 移动端页面控制器（H5Controller）
├── Middleware/
│   ├── DormitoryApiAuth.php          # 开放 API Bearer Token 鉴权 + 宿舍权限校验
│   ├── DormitoryApiPermission.php    # 开放 API 模块权限校验别名 dormitory.can
│   └── ForceJsonResponse.php         # 开放 API 强制 JSON 响应别名 dormitory.json
├── Models/                           # 13 个模型（app_cmspro_dormitory_ 前缀）
├── Services/                         # 13 个业务服务（事务、行锁、日志、H5 访问、概览统计）
├── Migrations/                       # 14 个迁移文件（13 张业务表 + 基础字段补齐）
├── Tests/                            # DormitoryTestCase + 10 个 Feature 测试文件（61 用例 / 1470 断言）
├── Views/Admin/                      # 21 个后台 Blade 视图
├── Views/H5/                         # H5 移动端单页视图（index.blade.php，兼容 H5 与 WebOS 移动模式）
├── Assets/                           # 应用静态资源目录（icons/ 等）
├── Install.php                       # 安装 / 升级 / 卸载逻辑
├── ServiceProvider.php               # 路由、视图、中间件别名、配置注册
├── helpers.php                       # 应用辅助函数
├── manifest.json                     # 应用元数据唯一声明源
├── icon.svg                          # 应用图标
└── doc/                              # 应用文档（三份）
```

## 3. 应用文档

| 文档 | 说明 |
|------|------|
| [CmsPro-宿舍管理-特性清单.md](doc/CmsPro-宿舍管理-特性清单.md) | 框架能力落地位置、数据表、模块服务、权限菜单与测试清单 |
| [CmsPro-宿舍管理-使用指南.md](doc/CmsPro-宿舍管理-使用指南.md) | 安装、配置、推荐流程、后台页面与开放 API 使用说明 |
| [CmsPro-宿舍管理-扩展指南.md](doc/CmsPro-宿舍管理-扩展指南.md) | Service 调用、模型引用、辅助函数与二次开发注意事项 |