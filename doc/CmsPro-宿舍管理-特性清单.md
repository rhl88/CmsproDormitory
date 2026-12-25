# 宿舍管理 · 特性清单

> 版本：1.0.0 | 更新日期：2026-12-25
> 应用版本：1.0.0 | 应用 ID：`cmspro.dormitory`

> 本文档系统整理本应用覆盖的 CmsPro v5 框架特性，并标注对应实现位置，作为应用开发与二次开发的官方参考。

---

## 一、应用体系架构

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 1 | 目录隔离 | 应用代码统一存放于 `app/Apps/CmsproDormitory/` | 应用根目录 |
| 2 | 命名空间隔离 | 全部类位于 `App\Apps\CmsproDormitory\` 命名空间 | 各 PHP 文件头部 |
| 3 | 数据库隔离 | 13 张表统一以 `app_cmspro_dormitory_` 为前缀 | `Migrations/*.php` |
| 4 | 视图隔离 | 视图命名空间 `cmspro.dormitory::` | `ServiceProvider::loadViews()` |
| 5 | 配置隔离 | 配置项 code 以 `app_cmspro_dormitory_` 为前缀，config 键为 `apps.cmspro.dormitory.*` | `manifest.json` / `Config/dormitory.php` / `Install.php` |
| 6 | manifest.json | 应用元数据唯一声明源（菜单 / 配置组 / 权限 / 提供者 / 安装类） | `manifest.json` |
| 7 | 目录名映射 | `app_id_to_class_name('cmspro.dormitory')` = `CmsproDormitory` | 应用目录名 |
| 8 | 框架零改动 | 全部代码位于应用目录内，白名单外零改动 | `app/Apps/CmsproDormitory/` |

## 二、终端覆盖

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 9 | 后台管理端（admin） | 中间件 `['web','auth:admin','permission:admin']`，前缀 `/admin/cmspro/dormitory` | `Routes/admin.php` / `Controllers/Admin/` |
| 10 | 开放 API（OpenAPI） | 无 web 会话与 CSRF，前缀 `/api/dormitory`，Bearer Token 认证（`dormitory.auth`） | `Routes/api.php` / `Controllers/Api/` / `Middleware/DormitoryApiAuth.php` |
| 10.1 | H5 移动端 | 单页移动端应用，公开访问（`web` 中间件，无需后台会话），默认前缀 `/h5/dormitory`（支持后台「H5设置」切换路径访问或域名绑定）；页面内用管理员账号登录开放 API 获取 Bearer Token（localStorage 持久化），提供首页概览、办理入住、入住/费用/房间记录查询、退宿、标记已缴与快速新增人员 | `Routes/h5.php` / `Controllers/H5/H5Controller.php` / `Views/H5/index.blade.php` |
| 10.2 | WebOS 移动端 | 后台入口 `/admin/cmspro/dormitory/mobile`（需 `checkin.view` 或 `manage` 权限），复用 H5 单页视图并开启 `webosMobile` 模式：加载 `webos-theme-init.js`、`webos-mobile.css`、`webos-mobile.js` 与 `wm-navbar`（返回桌面 / 桌面版），隐藏 H5 登录页与退出按钮，直接使用当前后台管理员会话与后台 `api/*` 接口；`manifest.json` 顶层声明 `mobile.support=true`、`entry=/admin/cmspro/dormitory/mobile`、`phone/pad=true`、`ui=wm`，供 WebOS 移动端应用目录识别 | `Controllers/Admin/MobileController.php` / `Routes/admin.php` / `Views/H5/index.blade.php` / `manifest.json` |

## 三、路由系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 11 | 路由文件按端拆分 | `admin.php`（后台页面+数据接口）、`api.php`（开放 API）与 `h5.php`（H5 移动端）分离 | `Routes/` |
| 11.1 | H5 路由注册 | `ServiceProvider::registerHomeRoutes()` 按 `H5AccessService` 读取后台「H5设置」：路径模式按访问路径（默认 `h5/dormitory`）+ `['web']` 中间件加载 `Routes/h5.php`；域名绑定模式按绑定域名注册 `Routes/home.php`，由 `Controllers/Home/H5Controller` 返回同一个 H5 视图（框架 `AppServiceProvider` 提前注册时由 `domain_routes_registered.cmspro.dormitory` 避免重复） | `ServiceProvider.php` / `Routes/h5.php` / `Routes/home.php` / `Controllers/Home/H5Controller.php` / `Services/H5AccessService.php` |
| 12 | 页面/接口分离 | 页面路由挂根路径返回 Blade 视图，数据接口统一挂 `api/` 子前缀 | `Routes/admin.php` |
| 13 | 路由参数约束 | `{id}` 一律 `whereNumber('id')` 约束 | `Routes/admin.php` / `Routes/api.php` |
| 14 | 登录限流 | `POST /api/dormitory/login` 挂 `throttle:5,1`；登录成功后业务接口组挂 `throttle:120,1` | `Routes/api.php` |
| 15 | 统一响应 | 后台数据接口 `{code:0,msg,message,count,data}`（Layui table 数据源）；开放 API `{code,message,data,timestamp}` | `Controllers/Admin/AdminBaseController.php` / `Controllers/Api/BaseApiController.php` |

## 四、数据层

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 16 | 迁移幂等 | `up()` 前 `Schema::hasTable()` 检查，`down()` 用 `dropIfExists()` | `Migrations/*.php` |
| 17 | SQLite 兼容 | 表备注 `ALTER TABLE ... COMMENT` 用 `DB::getDriverName() !== 'sqlite'` 包裹（测试环境跳过） | `Migrations/*.php` |
| 18 | 表和字段备注 | 每字段 `->comment()`，每表 `DB::statement(... COMMENT ...)` | `Migrations/*.php` |
| 19 | 时间字段规范 | 使用 `create_time` / `update_time`（非 Laravel 默认） | `Models/*.php` 的 `CREATED_AT` / `UPDATED_AT` 常量 |
| 20 | 日期格式规范 | 模型 `$casts` 为 `datetime:Y-m-d H:i:s`；纯日期字段为 `date:Y-m-d`，禁止 ISO 8601 输出 | `Models/*.php` |
| 21 | BaseModel 继承 | 13 个模型均继承 `App\Models\BaseModel` | `Models/` |
| 22 | Service 层 | 11 个 Service 封装业务校验、事务、日志记录，控制器只做参数校验与响应 | `Services/` |
| 23 | 事务与行锁 | 物品出入库、入住退宿等写操作用 `DB::transaction` + `lockForUpdate()` | `Services/ItemService.php` / `Services/CheckinService.php` |

### 4.1 数据表清单（13 张）

| 表名 | 说明 | 迁移文件 |
|------|------|---------|
| `app_cmspro_dormitory_buildings` | 宿舍楼栋（名称唯一、排序、状态、备注；楼层表单「所属楼栋」下拉数据源，迁移时按已有楼层楼栋或默认「主楼」初始化） | `..._000014_...` |
| `app_cmspro_dormitory_floors` | 宿舍楼层（楼栋 / 楼层名称 / 楼层序号） | `2026_12_23_000001_create_app_cmspro_dormitory_floors_table.php` |
| `app_cmspro_dormitory_room_types` | 房间类型（自定义名称、可住人数、默认租金/押金） | `..._000002_...` |
| `app_cmspro_dormitory_rooms` | 房间（楼层、房型、房间号、可住人数、性别限制、租金押金、房态、当前在住数） | `..._000003_...` |
| `app_cmspro_dormitory_residents` | 入住人资料（姓名、性别、联系电话、证件号、单位、紧急联系人） | `..._000004_...` |
| `app_cmspro_dormitory_checkins` | 入住登记（人员、房间、入住/预计退宿/退宿日期、租金押金、状态） | `..._000005_...` |
| `app_cmspro_dormitory_fee_records` | 费用记录（押金 / 租金 / 水电 / 其他，收款状态与日期） | `..._000006_...` |
| `app_cmspro_dormitory_item_categories` | 物品分类 | `..._000007_...` |
| `app_cmspro_dormitory_items` | 物品档案（名称、资产编号、规格、单位、价格、仓库库存） | `..._000008_...` |
| `app_cmspro_dormitory_room_items` | 房间物品配置（房间 + 物品 → 数量） | `..._000009_...` |
| `app_cmspro_dormitory_item_movements` | 物品出入库/调拨流水（类型、数量、变动前后库存、操作人） | `..._000010_...` |
| `app_cmspro_dormitory_change_logs` | 业务变动日志（模块、动作、目标、描述、操作人） | `..._000011_...` |
| `app_cmspro_dormitory_api_tokens` | 开放 API 令牌（管理员 ID、名称、SHA256 哈希、过期时间、最近使用时间、状态） | `..._000012_...` |

> 基础字段补齐（迁移 `2026_12_23_000013_add_status_and_update_time_for_dormitory_tables.php`，幂等）：三张表补充统一规范字段——`room_items.status`（1 启用 / 0 停用，默认 1）；`item_movements.status`（1 正常 / 0 作废，默认 1）与 `update_time`；`change_logs.status`（1 正常 / 0 隐藏，默认 1）与 `update_time`（对应模型 `UPDATED_AT='update_time'`）。对应模型常量：`RoomItem::STATUS_ENABLED/STATUS_DISABLED`、`ItemMovement::STATUS_NORMAL/STATUS_VOID`、`ChangeLog::STATUS_NORMAL/STATUS_HIDDEN`。

### 4.2 业务模块与 Service

| 模块 | Service | 核心能力 |
|------|---------|---------|
| 楼栋 | `BuildingService` | 分页/筛选（含使用楼层数 `floors_count`）、启用选项、增删改；名称唯一校验；改名同步更新楼层 `building`；存在楼层引用时拒绝删除；`ensureExists()` 兜底建档 |
| 楼层 | `FloorService` | 分页/筛选、下拉选项、增删改；楼层下存在房间时拒绝删除；保存楼层时兜底确保楼栋记录存在 |
| 房型 | `RoomTypeService` | 自定义房型（容量、默认租金押金）、下拉选项（含默认值）、增删改 |
| 房间 | `RoomService` | 分页/筛选、详情（在住人员+房间物品）、`refreshOccupancy()` 联动房态、同楼层房间号唯一、删除保护；`create` / `update` 支持 `syncRoomItems()` 按 `item_ids` 同步房间物品（新勾选从仓库调入 1 件、取消勾选全部退回仓库并写流水） |
| 人员资料 | `ResidentService` | 分页/筛选（含在住/未入住）、下拉选项、增删改；有入住记录拒绝删除 |
| 入住登记 | `CheckinService` | 入住校验（人员正常/无在住记录、房间非维修停用、未满员、性别限制）、入住/退宿/删除联动房态与人数 |
| 费用记录 | `FeeService` | 关联入住记录自动补全人员与房间、金额校验、增删改 |
| 物品分类 | `ItemCategoryService` | 增删改与下拉选项 |
| 物品台账 | `ItemService` | 档案管理、入库 `stockIn`、调拨 `assign`、房间处理 `roomAction`（退回/报修/报废/丢失）、盘点 `adjust`、流水查询、房间物品查询；`options()` 返回含库存、单位、规格、分类、状态；库存不足/房间在用时保护 |
| 变动日志 | `LogService` | 统一记录模块动作日志、分页查询、日期区间解析（`date_range`） |
| API 认证 | `AuthService` | 管理员账号密码换取 Bearer Token、令牌注销、管理员资料 |

### 4.3 模型常量

| 模型 | 常量 |
|------|------|
| `Building` | `STATUS_ENABLED=1`（启用）、`STATUS_DISABLED=0`（停用）；`floors()` by `name` → `floors.building` |
| `Room` | `STATUS_FREE=0`（空闲）、`STATUS_OCCUPIED=1`（在住）、`STATUS_REPAIR=2`（维修）、`STATUS_DISABLED=3`（停用）；`GENDER_ANY=0`、`GENDER_MALE=1`、`GENDER_FEMALE=2` |
| `Checkin` | `STATUS_LIVING=1`、`STATUS_CHECKED_OUT=2`；`DEPOSIT_UNPAID=0`、`DEPOSIT_PAID=1`、`DEPOSIT_REFUNDED=2` |
| `FeeRecord` | `TYPE_DEPOSIT=1`、`TYPE_RENT=2`、`TYPE_UTILITY=3`、`TYPE_OTHER=4`；`STATUS_UNPAID=0`、`STATUS_PAID=1`、`STATUS_REFUNDED=2` |
| `Item` | `STATUS_ENABLED=1`、`STATUS_DISABLED=0` |
| `ItemMovement` | `TYPE_IN='in'`、`TYPE_ASSIGN='assign'`、`TYPE_RETURN='return'`、`TYPE_REPAIR='repair'`、`TYPE_SCRAP='scrap'`、`TYPE_LOST='lost'`、`TYPE_ADJUST='adjust'` |
| `ChangeLog` | `moduleOptions()`：building/floor/roomtype/room/resident/checkin/fee/itemcategory/item；`actionName()`：create/update/delete/checkin/checkout/stock_in/assign/return/repair/scrap/lost/adjust |
| `ApiToken` | `STATUS_ACTIVE=1`、`STATUS_DISABLED=0`；`generateToken()`、`findValidToken()` |

## 五、钩子系统

本应用当前版本未注册 Action / Filter 钩子，也未暴露自定义钩子点。与其他应用的扩展协作通过 Service 层、辅助函数与开放 API 完成（见《扩展指南》）。

## 六、配置系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 24 | 配置三向同步 | 以 `manifest.json` 为唯一基准：新增缺失项、同步结构并保留用户已保存 value、清理残留项 | `Install::seedDefaultConfigs()` |
| 25 | 配置读取 helper | `cmspro_dormitory_config($key, $default)` 优先读 `config_items`，回退 `Config/dormitory.php`，带缓存 | `helpers.php` |
| 26 | 配置缓存清理 | 保存设置或升级后调用 `cmspro_dormitory_forget_config_cache()` | `Controllers/Admin/SettingController.php` / `Install::clearAppCache()` |
| 27 | 设置保存白名单 | 只处理 `ALLOWED_KEYS` 中的键，switch 字段归一化为 `'1'/'0'`，ConfigItem 不存在时按 manifest 配置组补建 | `Controllers/Admin/SettingController.php` |

### 6.1 配置项（4 个配置组 / 7 个配置项）

| 配置组（name / title） | 配置项 | 默认值 | 说明 |
|------|------|------|------|
| `general_settings` / 基础设置 | `per_page` | 20 | 后台列表每页条数（1-100） |
| | `token_expire_hours` | 168 | 开放 API 令牌有效期（小时），0 表示永不过期 |
| `checkin_settings` / 入住设置 | `auto_room_status` | 1 | 联动房态：入住置为在住、退宿无人员时置为空闲 |
| `item_settings` / 物品设置 | `low_stock_warn` | 0 | 库存预警值，仓库库存低于该值时预警，0 表示不预警 |
| `h5_settings` / H5设置 | `access_mode` | `path` | H5 访问模式：`path` 路径访问 / `domain` 域名绑定 |
| | `access_path` | `h5/dormitory` | 路径访问模式下的相对路径（自动去首尾斜杠，禁止 `admin/`、`api/` 开头） |
| | `access_domain` | 空 | 域名绑定模式下的域名，可逗号分隔多个；保存时自动去协议/路径/端口冗余并转小写 |

## 七、权限系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 28 | 权限声明 | manifest 声明 37 条权限，`name` 全部中文 | `manifest.json` permissions |
| 29 | 后端校验 | 后台控制器每动作调用 `hasPermission(code)`，无权限返回 `40101 / 403` | `Controllers/Admin/AdminBaseController.php` |
| 30 | 总权限 | `cmspro.dormitory.manage`（宿舍管理总权限） | `manifest.json` |
| 31 | 开放 API 登录权限 | `AuthService::canAccessDormitory()`：`super_admin` 或拥有任意 `cmspro.dormitory.` 权限点的管理员才可登录；无宿舍权限抛业务异常，接口返回 HTTP 401 / `code=40001` | `Services/AuthService.php` / `Controllers/Api/AuthController.php` |
| 32 | 开放 API 鉴权与模块权限 | `DormitoryApiAuth` 校验令牌后加载管理员并检查宿舍权限，缺失/无权限返回 HTTP 403 / `40101`；`DormitoryApiPermission`（别名 `dormitory.can`，支持多权限参数任一满足）按接口模块校验 `floor.view`、`room.view`、`resident.create`、`checkin.update`、`item.stock`、`log.view` 等权限点，`super_admin` 自动放行 | `Middleware/DormitoryApiAuth.php` / `Middleware/DormitoryApiPermission.php` / `Routes/api.php` |
| 33 | 设置页权限 | 后台设置页 `index()`、`getSettings()`、`update()` 均校验 `cmspro.dormitory.setting.edit`，无权限返回 HTTP 403 / `40101` | `Controllers/Admin/SettingController.php` |

权限清单（按模块）：`manage`；`floor` / `roomtype` / `room` / `resident` / `checkin` / `fee` / `itemcategory` 各含 `.view` `.create` `.update` `.delete`；`item` 含 `.view` `.create` `.update` `.delete` `.stock`；`movement.view`；`log.view`；`setting.edit`。

## 八、用户扩展字段

本应用不涉及后台用户/前台用户扩展字段。

## 九、安装 / 卸载 / 升级

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 31 | 迁移兜底 | `runMigrations()` 遍历 `Migrations/*.php` 逐个 `up()`，并写入 `migrations` 表记录去重 | `Install::runMigrations()` |
| 32 | 卸载可逆 | `uninstall()` 清理配置 → `rollbackMigrations()` 逆序 `down()` 并删除迁移记录 → 清缓存 | `Install::uninstall()` |
| 33 | 升级幂等 | `upgrade($from, $to)` 执行增量迁移 + 配置三向同步 + 清缓存 | `Install::upgrade()` |

## 十、视图规范

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 34 | 列表页结构 | `pear-container` + 搜索卡 + 表格卡；搜索区无 label 平铺；工具栏 `layui-btn-sm`；操作列 `layui-btn-xs` 纯文字 | `Views/Admin/*/index.blade.php` |
| 35 | Layui table 配置 | `skin:false` + 完整 `page` 对象 + `request:{pageName:'page',limitName:'per_page'}` + `parseData` | `Views/Admin/*/index.blade.php` |
| 36 | 弹窗规范 | `shade:[0.5,'#000']`、`shadeClose:false`、`closeBtn:1`、显式 `area` | `Views/Admin/*/index.blade.php` |
| 37 | 表单页模式 A | 完整 HTML + 固定底部保存栏 + 标签 ≤5 汉字 + 字段说明仅通过 `field-tips` 悬停 `layer.tips` 承载 | `Views/Admin/*/form.blade.php` |
| 38 | 设置页 | 顶部四 Tab（基础 / 入住 / 物品 / H5设置）+ 固定底栏 + `.pear-container{padding-bottom:70px}`；H5设置 Tab 含 H5 预览链接、访问模式单选（Layui 渲染）、访问路径、绑定域名，按模式显隐字段并实时刷新预览地址 | `Views/Admin/settings/index.blade.php` |
| 38.1 | 房间表单双 Tab 布局 | 顶部「房间信息」「房间物品」两个 Tab，房间新增/编辑弹窗 `area: ['1020px', '500px']`；房间信息 Tab 保持所在楼层/所属房型/房间号、房间名称/可住人数/性别限制、房态/排序、面积/租金/押金分组同行（`layui-col-md4`）与备注整行；房间物品 Tab 按物品分类分组卡片勾选（显示房间在用/在库库存徽标，仓库无库存或已停用不可选，编辑时回显已配置物品），保存时按勾选差异同步 `room_items`：新勾选从仓库调入 1 件并写 `assign` 流水，取消勾选将房间内该物品全部退回仓库并写 `return` 流水（接口 `/admin/cmspro/dormitory/api/rooms/item-options`，提交带 `sync_items=1` 与 `item_ids[]`，库存不足整单回滚） | `Views/Admin/rooms/form.blade.php` / `Views/Admin/rooms/index.blade.php` / `Controllers/Admin/RoomController.php` / `Services/RoomService.php` |
| 38.2 | 人员表单布局 | 姓名与性别两列同行（`layui-col-md6`，弹窗宽 1020px 时生效），其余字段两列、备注整行；人员新增/编辑弹窗 `area` 1020px × 490px | `Views/Admin/residents/form.blade.php` / `Views/Admin/residents/index.blade.php` |
| 38.3 | 入住列表列宽对齐 | 入住登记表「房间」列使用 `minWidth: 160`（不固定 `width`），由 Layui 按容器宽度分配剩余宽度，避免宽屏下表头被拉伸而数据列保持固定宽导致错位 | `Views/Admin/checkins/index.blade.php` |
| 38.4 | 入住表单布局 | 办理入住/编辑弹窗 1020px × 490px；入住人员/入住房间两列，床位号/入住日期/预计退宿三列同行，租金/押金/押金状态三列同行，备注整行 | `Views/Admin/checkins/form.blade.php` / `Views/Admin/checkins/index.blade.php` |
| 38.5 | 费用表单布局 | 新增/编辑费用记录弹窗 1020px × 490px；入住记录/入住人员/房间改为 `lay-search` 可搜索下拉（AJAX 填充后 `form.render('select')` 重建）；入住记录/入住人员/房间、费用类型/金额/周期、应缴日期/实缴日期/缴费状态各三列同行，备注整行 | `Views/Admin/fees/form.blade.php` / `Views/Admin/fees/index.blade.php` |
| 38.6 | 物品弹窗高度 | 新增/编辑物品弹窗 `area` 620px × 490px（宽度不变，表单内容超出时内部滚动） | `Views/Admin/items/index.blade.php` |
| 38.7 | 物品操作下拉 | 操作列「更多」改为 Layui `dropdown` 点击下拉菜单（调入房间/房间物品处理/盘点调整/查看出入库流水/删除物品，按权限过滤），不再弹层；调入房间、房间物品处理弹窗的房间下拉改为 `lay-search` 可搜索下拉（选项填充后重新渲染） | `Views/Admin/items/index.blade.php` |
| 38.8 | 下拉统一 Layui 渲染（U39/U63） | 后台全部 `<select>`（含静态与 AJAX 动态填充选项、弹层内下拉）统一由 Layui 渲染，全视图禁止 `lay-ignore`；动态填充后调用 `form.render('select', 表单过滤器)` 重新渲染；房型/选房联动改用 `form.on('select(...)')`；搜索类长下拉加 `lay-search`；重置按钮触发后重新渲染搜索区下拉 | `Views/Admin/**` |
| 38.9 | 短下拉宽度与单行搜索（U64/U65） | 下拉显示文案 ≤5 汉字时容器固定 `width: 120px`（押金状态、费用类型、缴费状态、性别、房态、状态、物品处理方式等），>5 汉字或动态下拉按内容 150–180px（搜索区 160px）；11 个后台列表页搜索表单统一改为单行 flex（`flex-wrap: nowrap; overflow: visible;`），筛选项与查询/重置按钮同行不换行，禁止搜索行及祖先使用 `overflow-x: auto` / `overflow: auto` / `overflow: hidden`（会裁剪 Layui 下拉选项面板），楼层页「楼栋管理」按钮固定最右侧 | `Views/Admin/**` |
| 38.10 | 错误提示解析（I4） | 后台全部 AJAX `error` 回调在 `xhr.responseJSON` 缺失时解析 `xhr.responseText` 中的 JSON `message`/`msg`，避免仅显示硬编码兜底文案 | `Views/Admin/**` |
| 39 | Blade 转义 | `<script type="text/html">` 块用 `@verbatim ... @endverbatim` 包裹；所有下拉统一 Layui 渲染，不使用 `lay-ignore` | `Views/Admin/**` |
| 40 | 公共权限脚本 | 引入 `admin.partials.permission-script`，统一 `$.ajaxSetup` 处理 CSRF 与 401 | `Views/Admin/**` |
| 40.1 | H5 移动端视图 | 单文件移动端 SPA：引用本地 Layui CSS 图标字体（`/CmsProUi/component/layui/css/layui.css`，不依赖外部 CDN），无内联 `style`、无内联 SVG/emoji（图标统一 Layui `layui-icon`）；登录页（账号密码换令牌）、底部四 Tab（首页/入住/记录/我的）、首页概览与当前在住、办理入住（人员/房间底部弹层选择器带搜索、按人员性别过滤可入住房间、自动带出租金押金、现场新增人员）、记录（入住记录搜索/状态筛选/退宿、费用记录筛选/标记已缴、房间列表与详情弹层展示在住人员及房间物品）；四档响应式断点（<360 / 360–767 / ≥768 / ≥1024，内容区 640px 居中，1/2/3/4 列）；首屏与加载使用骨架屏，Toast 支持 success/error/info（图标+配色+同文案 800ms 防抖），触控目标 ≥44×44px、相邻可点击间距 ≥8px、输入框字号 16px、清晰焦点环、弹层/对话框 ARIA 语义与 `prefers-reduced-motion` 降动效 | `Views/H5/index.blade.php` |
| 40.2 | WebOS 移动端视图 | 同一份 H5 视图在 `$webosMobile=true` 时切换为 WebOS 移动壳模式：引入 `webos-theme-init.js`、`webos-mobile.css`、`webos-mobile.js`，顶部输出 `wm-page` + `wm-navbar`（返回桌面 `WM.shell.exit('/admin/cmspro/webos/mobile')`、桌面版链接），隐藏登录页/退出按钮与重复 `.app-header`；`api()` 改走 `/admin/cmspro/dormitory/api` 并携带 CSRF 与同源 Cookie，把后台 Layui 列表响应 `{data:[...],count}` 归一化为 `{items,total}`，401 跳转 `/admin/login?redirect=…`；`boot()` 跳过令牌登录流程，直接用当前管理员进入主界面；集成 `WM.viewportGuard` 宽视口回桌面 | `Views/H5/index.blade.php` / `Controllers/Admin/MobileController.php` |

## 十一、菜单系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 41 | 菜单声明 | 一级菜单「宿舍管理」（`code: admin_cmspro_dormitory`，无 path）+ 11 个子菜单 | `manifest.json` menus |
| 42 | 菜单项 | 楼层管理 / 房型管理 / 房间管理 / 人员资料 / 入住登记 / 费用记录 / 物品分类 / 物品台账 / 出入库记录 / 变动日志 / 应用设置 | `manifest.json` menus |
| 42.1 | 楼栋管理入口 | 不占后台菜单：楼层列表页搜索行最右侧「楼栋管理」按钮弹出层打开 `/admin/cmspro/dormitory/buildings`（含列表与新增/编辑表单页），权限复用 `floor.view/create/update/delete` | `Views/Admin/floors/index.blade.php` / `Views/Admin/buildings/` / `Controllers/Admin/BuildingController.php` |

## 十二、测试

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 43 | 应用级测试 | 基类 `DormitoryTestCase`（SQLite 内存库 + 手动注册 ServiceProvider + 超级管理员登录），10 个 Feature 测试文件 61 个用例（1470 断言） | `Tests/DormitoryTestCase.php` / `Tests/Feature/` |
| 44 | 覆盖范围 | 后台 CRUD、入住退宿房态联动、费用记录、房间表单物品勾选与库存联动、物品出入库/调拨/盘点、页面渲染、设置保存、日志查询、开放 API 认证与读写、安装/卸载、H5 移动端闭环 | `Tests/Feature/*Test.php` |
| 45 | 验收回归 | 开放 API 普通 POST 强制 JSON 校验、后台/API 写接口校验矩阵（必填置空/类型错误 422 不落库、更新校验原记录不变、合法空值走默认）、选项与详情派生字段、剩余更新/删除/批量删除写接口、基础字段新列存在与默认值 | `Tests/Feature/AcceptanceRegressionTest.php` |
| 46 | 楼栋管理 | 楼栋增删改查（重名/必填校验、改名同步楼层、有楼层引用拒绝删除）、列表 `floors_count`、启用选项、楼层页楼栋管理入口与楼层表单楼栋下拉渲染、楼层保存仅接受已有楼栋、日志按 building 模块筛选 | `Tests/Feature/BuildingTest.php` |
| 46.1 | H5 移动端 | H5 页面公开访问与移动端结构渲染；开放 API `POST /residents` 现场新增人员、未登录 401、校验 422；「新增人员 → 入住 → 人员筛选变化 → 概览/房间详情 → 记录查询 → 退宿」闭环；费用创建/标记已缴/按状态与关键词查询、房间列表与详情 | `Tests/Feature/H5Test.php` |
| 46.2 | 房间物品勾选同步 | 房间表单双 Tab 与弹层 1020px × 500px 渲染断言；`rooms/item-options` 返回物品规格/分类/状态；新增房间勾选物品扣减仓库库存并写入调拨流水、普通编辑不改动物品、取消勾选退回仓库与流水、全部取消清空；库存不足 / 不存在 / 停用物品 422 且房间新增整体回滚 | `Tests/Feature/FloorRoomResidentTest.php` / `Tests/Feature/PageSettingLogTest.php` |
| 46.3 | 验收整改回归 | 开放 API 登录拒绝无宿舍权限管理员（401/40001）、单模块权限访问其他模块与写接口被拒（403/40101）、移除角色权限后令牌立即失效；设置页 `index/getSettings/update` 无 `setting.edit` 返回 403/40101；`ItemService::assign()` 拒绝停用物品；`RoomService::syncRoomItems()` 中途失败时退回动作整体回滚；后台与开放 API 入住详情均断言人员/房间/楼层/房型关联与租金押金字段 | `Tests/Feature/OpenApiTest.php` / `Tests/Feature/PageSettingLogTest.php` / `Tests/Feature/ItemMovementTest.php` / `Tests/Feature/CheckinFeeTest.php` |
| 46.4 | H5 访问设置与 WebOS 移动端 | 设置页包含「H5设置」Tab；H5 访问配置默认值、保存规范化（路径去首尾斜杠/域名去协议路径转小写）与校验（路径模式必填且禁 `admin`/`api`、域名模式必填）；`H5AccessService` 路径/域名/预览地址规范化；`manifest.json` 声明 H5 配置组与 `mobile`；WebOS 移动页渲染 `wm-navbar` 并复用后台 API；无权限管理员 403；移动端概览接口与费用状态接口可用。注：自定义路径/域名切换后的实际路由重注册、WebOS 桌面入口展示与浏览器点击交互需人工验证 | `Tests/Feature/H5AccessAndMobileTest.php` / `Tests/Feature/InstallTest.php` |

运行命令：`php artisan test app/Apps/CmsproDormitory/Tests`

## 十三、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-12-23 | 初始版本：楼层、房型、房间、人员资料、入住/退宿、押金租金、物品仓库与房间配置、出入库/调拨台账、变动日志、应用设置、开放 API |
| 1.0.0 物品操作下拉 | 2026-12-23 | 物品操作列「更多」改为点击下拉菜单；调入房间/房间物品处理的房间下拉支持搜索；PageSettingLogTest 增加断言 |
| 1.0.0 物品弹窗高度 | 2026-12-23 | 物品新增/编辑弹窗高度调整为 490px；PageSettingLogTest 增加弹窗尺寸断言 |
| 1.0.0 费用表单布局 | 2026-12-23 | 费用新增/编辑弹窗调整为 1020px × 490px；入住记录/入住人员/房间改为下拉搜索；费用类型/金额/周期同行，应缴/实缴日期同行；PageSettingLogTest 增加费用表单布局断言 |
| 1.0.0 入住表单布局 | 2026-12-23 | 办理入住/编辑弹窗调整为 1020px × 490px；租金/押金/押金状态同一行显示（三列 md4），床位号/入住日期/预计退宿同排三列；PageSettingLogTest 增加入住表单布局断言 |
| 1.0.0 入住列表列对齐 | 2026-12-23 | 修复入住登记列表宽屏下表头与数据列错位：房间列改为 `minWidth: 160` 自适应列，PageSettingLogTest 增加列配置断言 |
| 1.0.0 人员表单布局 | 2026-12-23 | 人员新增/编辑弹窗高度调整为 490px、宽度 1020px，姓名与性别同一行显示；PageSettingLogTest 增加人员表单布局断言 |
| 1.0.0 房间表单布局 | 2026-12-23 | 房间表单新增「房间信息」区块标题：所在楼层/房型/房间号、房间名称/可住人数/性别限制、面积/租金/押金三列同行，房态/排序两列同行；房间表单弹窗加宽至 1020px；PageSettingLogTest 增加布局结构断言 |
| 1.0.0 楼栋管理 | 2026-12-23 | 新增楼栋管理（表 `app_cmspro_dormitory_buildings`，迁移 000014）：楼层列表页搜索行右侧「楼栋管理」弹出层完成楼栋增删改查；楼层表单所属楼栋由文本输入改为下拉选择；楼栋改名同步楼层、有楼层引用时禁止删除；变动日志增加 `building` 模块；新增 `BuildingTest` |
| 1.0.0 验收整改 | 2026-12-23 | 修复验收报告全部未过项：开放 API 组强制 JSON 中间件；控制器路由参数兼容字符串 ID 并转整型；迁移 000013 补齐 `room_items.status`、`item_movements.status/update_time`、`change_logs.status/update_time`；清理 `FloorController::buildings()` 死代码；全部 19 个视图表单标签宽度对齐、搜索区栅格自适应、设置页保存范围提示、登录跳转回跳、401 静默、提交防重与加载遮罩、弹窗关闭刷新列表、权限脚本位置与操作列权限围栏动态化；新增 `Tests/Feature/AcceptanceRegressionTest.php` 9 个用例；新增 `README.md` |
| 1.0.0 H5 移动端 | 2026-12-23 | 新增 H5 移动端单页 `/h5/dormitory`（`Routes/h5.php`、`Controllers/H5/H5Controller.php`、`Views/H5/index.blade.php`）：管理员登录、首页概览、办理入住（人员/房间搜索选择、现场新增人员）、入住/费用/房间记录查询、退宿与标记已缴；开放 API 新增 `POST /api/dormitory/residents` 快速新增人员；新增 `Tests/Feature/H5Test.php` 4 个用例 |
| 1.0.0 验收整改 | 2026-12-25 | 修复验收报告 2 个严重（开放 API 权限绕过、设置页无权限校验）+ 20 个强制项 + 建议项：新增 `DormitoryApiPermission` 中间件按模块校验权限、开放 API 业务接口限流 120/1、`AuthService` 登录校验宿舍权限；后台多视图色板/Layui Tab/checkbox/字段说明/弹窗高度/表格对齐与下拉搜索修正；H5 骨架屏、三类 Toast、四档断点、44px 触控、焦点可见性、ARIA 与本地 Layui 图标改造；`RoomService::syncRoomItems()` 事务化、`ItemService::assign()` 拒绝停用物品、`Install` 迁移失败中止；新增 `Assets/`；测试增至 9 个 Feature 文件 51 用例 / 1269 断言并同步文档 |
| 1.0.0 房间物品勾选 | 2026-12-23 | 房间新增/编辑弹层高度调整为 1020px × 500px；房间表单改为「房间信息」「房间物品」双 Tab，房间物品按分类分组卡片勾选并展示库存徽标；新增 `rooms/item-options` 接口与 `RoomService::syncRoomItems()`，保存时勾选差异与 `room_items`、仓库库存及出入库流水联动；`ItemService::options()` 增补 `spec` / `category_name` / `status`；`FloorRoomResidentTest` 新增库存联动用例 |
| 1.0.0 验收整改（下拉与搜索） | 2026-12-25 | 按新验收清单 U39/U63/U64/U65 全量整改：后台 7 个视图移除 13 处 `lay-ignore`（11 个下拉全部 Layui 渲染），动态填充后统一 `form.render('select', ...)`，房型/选房联动改为 `form.on('select(...)')`；短文案下拉容器固定 120px、长下拉/搜索下拉 150–180px；11 个列表页搜索表单改为单行 flex 不换行；29 处 AJAX 错误回调补充解析 `xhr.responseText`；新增回归测试，测试增至 9 个 Feature 文件 52 用例 / 1380 断言；后续修复搜索行 `overflow-x: auto` 隐式纵向裁剪导致 Layui 下拉选项不显示的问题，改为 `overflow: visible`（断言增至 1402） |
| 1.0.0 房间列表列宽调整 | 2026-12-25 | 房间列表「房间号」列固定宽度收窄为 90px，「楼层」列宽度由 150px 放宽至 300px |
| 1.0.0 人员列表列宽调整 | 2026-12-25 | 人员列表「姓名」列固定宽度 100px（满足 5 个汉字显示），「当前房间」列宽度由 150px 放宽至 300px |
| 1.0.0 入住列表列宽调整 | 2026-12-25 | 入住列表「房间」列自适应最小宽度由 160px 放宽至 220px |
| 1.0.0 房间列表列对齐 | 2026-12-25 | 房间列表「楼层」列改为 `minWidth: 300` 自适应列吸收剩余宽度，修复全固定列宽时表头与数据列错位 |
| 1.0.0 H5 访问设置 | 2026-12-25 | 新增 `H5AccessService`、`Controllers/Home/H5Controller`、`Routes/home.php`；`manifest.json` 新增 `h5_settings` 配置组（`access_mode`/`access_path`/`access_domain`，默认路径 `/h5/dormitory`）与 `mobile` 声明；设置页新增「H5设置」Tab（预览链接、访问模式、访问路径、绑定域名），`ServiceProvider` 按配置动态注册路径/域名 H5 路由，`SettingController` 支持校验规范化与缺失配置组补建；`Install` 配置键与 `Config/dormitory.php` 补齐默认值 |
| 1.0.0 WebOS 移动端 | 2026-12-25 | 新增 `OverviewService` 抽取概览统计口径，`OverviewController` 改为委托；新增 `Controllers/Admin/MobileController`（`/mobile` 入口、`/api/overview`）与 `FeeController::updateStatus()`（`POST /api/fees/{id}/status`）；H5 视图新增 `webosMobile` 模式（WebOS 移动壳资源与 `wm-navbar`、后台会话与后台 API 适配、401 跳后台登录、概览不依赖 Bearer Token）；新增 `H5AccessAndMobileTest` 8 用例，测试合计 10 个 Feature 文件 61 用例 / 1470 断言 |