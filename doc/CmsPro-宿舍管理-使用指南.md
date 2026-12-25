# 宿舍管理 · 使用指南

> 版本：1.0.0 | 更新日期：2026-12-25
> 应用版本：1.0.0 | 应用 ID：`cmspro.dormitory`

> 本指南帮助使用者快速安装、配置、运行和验证「宿舍管理」应用。

---

## 一、应用概述

宿舍管理应用面向企业宿舍、员工公寓、学校宿舍等场景，提供**从楼层房型配置、人员入住登记到房间物品台账**的一体化管理能力，类似轻量化的租房管理系统。

### 核心功能

- **楼层与房型**：按楼栋 + 楼层管理（楼层名称、序号、排序、启停）；房间类型可自定义（如单人间、双人间、四人间），每个房型可设可住人数与默认租金/押金
- **房间管理**：房间号、所属楼层与房型、可住人数、性别限制（不限/男/女）、租金、押金、房态（空闲/在住/维修/停用）；房间详情直接查看在住人员与房间物品
- **人员资料**：姓名、性别、联系电话、证件号、单位/部门、紧急联系人及电话、状态（正常/停用）；支持按「在住 / 未入住」筛选，列表带出所在房间
- **入住 / 退宿**：办理入住自动校验人员状态、是否重复入住、房间是否维修/停用、是否满员、性别是否匹配；入住后自动更新房间在住人数与房态，退宿后自动释放床位并联动房态（可在设置中关闭联动）
- **押金 / 租金记录**：费用类型（押金 / 租金 / 水电 / 其他）、金额、账期、应收日期、收款日期、状态（待收 / 已收 / 已退）
- **物品台账**：物品分类、物品档案（名称、资产编号、规格、单位、价格、仓库库存）；支持入库、调入房间、房间物品退回仓库/报修/报废/丢失、盘点调整；所有变动写入出入库流水（含变动前后库存与操作人）
- **变动日志**：记录各模块的新增、修改、删除、入住、退宿、出入库等操作，支持按模块、关键词、日期区间查询
- **应用设置**：每页条数、令牌有效期、房态联动开关、库存预警值
- **开放 API**：管理员账号密码换取 Bearer Token，供小程序、移动端或第三方系统查询与办理业务

---

## 二、环境要求

| 项目 | 要求 |
|------|------|
| PHP | >= 8.3 |
| CmsPro | >= 5.0.0 |
| 数据库 | MySQL 5.7+ / MariaDB 10.3+ |
| Web 服务器 | Nginx / Apache（需支持 URL 重写） |

无其他应用依赖。

---

## 三、安装

### 3.1 命令行安装

```bash
php artisan app:install cmspro.dormitory
php artisan app:enable cmspro.dormitory
```

> 安装过程自动：执行 14 个迁移建表 → 注册 3 个配置组 4 个配置项 → 写入菜单与权限。应用目录 `app/Apps/CmsproDormitory/` 需带独立 `.git`，应用 `apps` 表 `path` 字段为相对路径 `app/Apps/CmsproDormitory`。

### 3.2 通过后台应用市场安装

1. 后台进入「应用市场」，上传或搜索「宿舍管理」，点击安装并启用
2. 在「角色管理」为需要的角色分配「宿舍管理」相关权限（超级管理员默认拥有全部权限）
3. 刷新后台，左侧菜单出现「宿舍管理」目录

### 3.3 验证安装

| 检查项 | 预期 |
|--------|------|
| 后台菜单 | 出现「宿舍管理」目录，含 11 个子菜单（楼层管理 … 应用设置） |
| 数据表 | `app_cmspro_dormitory_*` 共 13 张表已创建 |
| `apps` 表 | 存在 `app_id=cmspro.dormitory` 且 `path=app/Apps/CmsproDormitory`（相对路径） |
| 配置项 | `config_items` 中存在 `app_cmspro_dormitory_per_page`、`_token_expire_hours`、`_auto_room_status`、`_low_stock_warn` |
| 权限 | 角色权限列表出现 37 条「宿舍管理」相关权限 |

---

## 四、推荐使用流程

```mermaid
flowchart LR
    A[新增楼层] --> B[新增房型<br/>可自定义人数/默认租金押金]
    B --> C[新增房间<br/>选楼层/房型/房间号/房态]
    D[新增人员资料<br/>姓名/电话/紧急联系人] --> E[办理入住<br/>选人员+房间+入住日期]
    C --> E
    E --> F[登记押金/租金<br/>费用记录]
    C --> G[物品分类→物品档案<br/>入库 stock-in]
    G --> H[调入房间 assign]
    H --> I[退回/报修/报废/丢失<br/>盘点 adjust]
    E --> J[办理退宿<br/>自动释放床位与房态]
```

### 4.1 配置宿舍结构

1. **楼栋管理**：在楼层管理列表页搜索行最右侧点击「楼栋管理」弹出层，对楼栋进行新增 / 编辑 / 删除 / 查询（名称唯一、排序、状态、备注）；楼栋改名会同步更新使用该楼栋的楼层；楼栋下仍有楼层时不允许删除
2. **楼层管理** `/admin/cmspro/dormitory/floors`：所属楼栋从楼栋管理已有楼栋中下拉选择（默认第一个启用楼栋，停用楼栋标注「已停用」）、楼层名称（如「1F」）、楼层序号、排序、状态
3. **房型管理** `/admin/cmspro/dormitory/room-types`：名称（如「双人间」）、可住人数（如 2）、默认租金、默认押金
4. **房间管理** `/admin/cmspro/dormitory/rooms`：新增/编辑弹窗为 1020px × 500px，分「房间信息」「房间物品」两个 Tab：
   - **房间信息**：依次填写所在楼层 / 所属房型 / 房间号（同一行）、房间名称 / 可住人数 / 性别限制（同一行）、房态 / 排序（同一行）、面积 / 租金 / 押金（同一行）与备注；选择房型后自动带出默认可住人数/租金/押金；房间号同楼层唯一，房态可选空闲 / 在住 / 维修 / 停用
   - **房间物品**：按分类分组勾选房间配备的物品（如空调、冰箱、洗衣机、遥控器等），卡片会显示「房间在用 N 单位 / 在库 N 单位」徽标；仓库无库存或已停用的物品不可勾选；编辑房间时会回显当前已配置的物品。保存时按勾选差异与物品台账联动：新勾选会从仓库调入 1 件并写入调拨流水，取消勾选会把房间内该物品全部退回仓库并写入退回流水；仓库库存不足时保存会失败并整体回滚。房间内物品数量增加/报修/报废等请仍到「物品台账」操作

### 4.2 人员与入住

1. **人员资料** `/admin/cmspro/dormitory/residents`：录入姓名、性别、联系电话、证件号、单位、紧急联系人及电话
2. **入住登记** `/admin/cmspro/dormitory/checkins` → 新增：选择人员与房间、填写入住日期（必填，默认当天）、预计退宿日期、床位号、租金、押金与押金状态
3. 提交时系统校验：人员正常且无在住记录、房间非维修/停用、未满员、性别与房间限制匹配；通过后房间「当前在住」+1，房态自动置为「在住」
4. 退宿：在入住列表点击「退宿」，填写退宿日期、押金处理（不退/已退）、备注；房间在住人数 -1，无在住人员时房态自动置为「空闲」

### 4.3 费用记录

- **费用记录** `/admin/cmspro/dormitory/fees`：选择关联入住记录（自动带出人员与房间）或直接选人员；选择类型（押金 / 租金 / 水电 / 其他）、金额、账期（如 `2026-12`）、应收日期、状态（待收 / 已收 / 已退）、收款日期

### 4.4 物品台账

1. **物品分类** `/admin/cmspro/dormitory/item-categories`：如「电器」「家具」「遥控器」
2. **物品台账** `/admin/cmspro/dormitory/items`：新增物品（名称、资产编号唯一、规格、单位、价格、初始库存）
   - 行操作「入库」：仓库库存 +N，写入 `in` 流水
   - 行操作「调入房间」：选择房间与数量，仓库 -N、房间 +N，写入 `assign` 流水
   - 行操作「更多」：房间物品处理（退回仓库 / 报修 / 报废 / 丢失，打开后可查看并操作该物品在各房间的数量）
   - 行操作「流水」：查看该物品出入库记录
   - 盘点调整：按正负数调整仓库库存，写入 `adjust` 流水
3. **出入库记录** `/admin/cmspro/dormitory/movements`：全局只读流水，可按物品、房间、类型、日期筛选

### 4.5 变动日志与设置

- **变动日志** `/admin/cmspro/dormitory/logs`：只读，按模块、关键词、日期区间查询
- **应用设置** `/admin/cmspro/dormitory/settings`：每页条数（1-100）、令牌有效期（小时，0 永不过期）、联动房态开关、库存预警值

---

## 五、后台页面清单

| 模块 | 列表页 | 表单页 |
|------|--------|--------|
| 楼层管理 | `/admin/cmspro/dormitory/floors` | `/admin/cmspro/dormitory/floors/form` |
| 楼栋管理（楼层页弹出层） | `/admin/cmspro/dormitory/buildings` | `/admin/cmspro/dormitory/buildings/form` |
| 房型管理 | `/admin/cmspro/dormitory/room-types` | `/admin/cmspro/dormitory/room-types/form` |
| 房间管理 | `/admin/cmspro/dormitory/rooms` | `/admin/cmspro/dormitory/rooms/form` |
| 人员资料 | `/admin/cmspro/dormitory/residents` | `/admin/cmspro/dormitory/residents/form` |
| 入住登记 | `/admin/cmspro/dormitory/checkins` | `/admin/cmspro/dormitory/checkins/form` |
| 费用记录 | `/admin/cmspro/dormitory/fees` | `/admin/cmspro/dormitory/fees/form` |
| 物品分类 | `/admin/cmspro/dormitory/item-categories` | `/admin/cmspro/dormitory/item-categories/form` |
| 物品台账 | `/admin/cmspro/dormitory/items` | `/admin/cmspro/dormitory/items/form` |
| 出入库记录 | `/admin/cmspro/dormitory/movements` | — |
| 变动日志 | `/admin/cmspro/dormitory/logs` | — |
| 应用设置 | `/admin/cmspro/dormitory/settings` | — |

### 5.1 H5 移动端

| 入口 | 说明 |
|------|------|
| `/h5/dormitory`（默认） | 移动端单页应用（不占后台菜单，手机浏览器直接访问）。使用 CMSPro 管理员账号密码登录后即可：查看宿舍概览与当前在住；办理入住（搜索选择人员与可入住房间、按性别过滤房间、自动带出租金押金、现场快速新增人员）；查询入住记录（按姓名/电话/房间号搜索、在住/已退宿筛选、办理退宿）；查询费用记录（按状态筛选、搜索、标记已缴）；查看房间列表及详情（在住人员、联系电话、房间物品）；退出登录。页面通过开放 API 操作，登录令牌保存在浏览器本地，过期或失效会自动回到登录页。界面支持 <360px / 360–767px / ≥768px / ≥1024px 四档断点（1/2/3/4 列自适应，内容区最大 640px 居中）、骨架屏首屏占位、成功/错误/信息三类 Toast（同文案 800ms 防抖）、44×44px 触控目标、清晰焦点环、弹层/对话框 ARIA 语义与 `prefers-reduced-motion` 降动效；图标统一使用本地 Layui 图标字体（`/CmsProUi/component/layui/`），不依赖外部 CDN。 |
| 后台「H5设置」Tab | 进入「应用设置 → H5设置」可配置：① **H5 预览链接**（按当前配置实时生成，可点击直接在手机/新窗口打开）；② **访问模式**：`路径访问`（走当前站点下的相对路径，默认 `h5/dormitory`）或 `域名绑定`（绑定独立域名，访问该域名根路径 `/` 即进入 H5）；③ **访问路径**（路径模式必填，可粘贴完整 URL 自动规范化，禁止 `admin/`、`api/` 开头）；④ **绑定域名**（域名模式必填，可逗号分隔多个；自动去掉协议、路径并转小写，预览默认使用 `https://首个域名/`）。 |
| WebOS 移动端 | 管理员登录后台后，访问 `/admin/cmspro/dormitory/mobile`（或从 WebOS 移动端应用列表进入，需应用已启用且当前管理员拥有「宿舍管理」菜单授权，并且具备 `checkin.view` 或 `manage` 权限）。页面复用 H5 移动端界面，但直接使用后台登录会话与后台接口，无需二次登录；顶部显示 WebOS 移动导航栏（返回桌面 / 打开桌面版），在 WebOS 移动外壳中打开时当前页宽度 ≥1200px 会自动返回桌面版。可完成概览、办理入住、入住记录/退宿、费用记录/标记已缴、房间列表与详情。 |

> 修改「访问路径」或「绑定域名」保存后，下一次请求即按新配置注册 H5 路由，旧地址不再生效；若选择域名绑定，请先把该域名解析并绑定到当前站点（Nginx/Apache 站点根目录指向 CMSPro `public/`），并按需配置 HTTPS 证书。数据库缺少 `h5_settings` 配置组的旧安装实例，保存设置时会按 `manifest.json` 自动补建分组与配置项。

---

## 六、开放 API 使用

### 6.1 认证流程

1. 使用**后台管理员账号密码**换取令牌（仅 `super_admin` 或拥有任意 `cmspro.dormitory.` 权限点的管理员可登录，无宿舍权限返回 HTTP 401 / `code=40001`）：

```http
POST /api/dormitory/login
Content-Type: application/json

{"username": "admin", "password": "你的后台密码", "name": "客户端名称（可选）"}
```

返回 `data.token`（明文仅返回一次，服务端只存 SHA256 哈希），有效期由配置 `token_expire_hours` 决定（默认 168 小时，0 表示永不过期）。

2. 后续请求携带请求头：`Authorization: Bearer {token}`（业务接口限流 120 次/分钟）

3. 每个业务接口按模块校验对应权限点（见下方接口清单及特性清单第七章），拥有任意一个所需权限点即放行；`super_admin` 自动放行。令牌有效但已失去全部宿舍权限或越权访问其他模块时返回 HTTP 403 / `code=40101`（`无访问权限`）。

### 6.2 接口清单（前缀 `/api/dormitory`）

| 方法 | 路径 | 说明 |
|------|------|------|
| POST | `/login` | 登录换取令牌（限流 5 次/分钟） |
| GET | `/me` | 当前令牌对应管理员资料 |
| POST | `/logout` | 注销当前令牌 |
| GET | `/overview` | 概览统计（楼层/房型/房间各房态/床位/人员/物品/费用） |
| GET | `/floors`、`/floors/{id}` | 楼层列表/详情 |
| GET | `/room-types` | 房型列表 |
| GET | `/rooms`、`/rooms/{id}` | 房间列表/详情（详情含在住人员、联系方式与房间物品） |
| GET | `/residents`、`/residents/{id}` | 人员资料列表/详情（列表项含 `in_room`、`room_name`，支持 `keyword`/`status`/`in_room`） |
| POST | `/residents` | 快速新增人员（供 H5 办理入住现场登记：`name` 必填，`gender`/`phone`/`id_card`/`org`/`emergency_contact`/`emergency_phone`/`remark` 选填） |
| GET/POST | `/checkins`、`/checkins/{id}` | 入住记录列表/详情/办理入住 |
| POST | `/checkins/{id}/checkout` | 办理退宿 |
| GET/POST | `/fees`、`/fees/{id}` | 费用记录列表/详情/新增 |
| POST | `/fees/{id}/status` | 更新收款状态（`status`、`paid_date`、`remark`） |
| GET | `/item-categories` | 物品分类列表 |
| GET | `/items`、`/items/{id}` | 物品列表/详情 |
| POST | `/items/{id}/stock-in` | 物品入库（`quantity`、`remark`） |
| POST | `/items/{id}/assign` | 调入房间（`room_id`、`quantity`、`remark`） |
| POST | `/items/{id}/room-action` | 房间物品处理（`room_id`、`quantity`、`type`=return/repair/scrap/lost、`remark`） |
| POST | `/items/{id}/adjust` | 盘点调整（`quantity` 可正可负、`remark`） |
| GET | `/items/{id}/movements` | 单个物品出入库流水 |
| GET | `/movements` | 全局出入库流水（只读） |
| GET | `/logs` | 变动日志（只读） |

### 6.3 响应结构

- 成功：`{"code":0,"message":"...","data":...,"timestamp":...}`
- 列表：`data` 为 `{"items":[...],"total":N,"page":1,"per_page":20}`
- 常见错误码：`40100` 令牌缺失/无效（HTTP 401）、`40001` 登录无宿舍权限（HTTP 401）或参数/业务校验失败（HTTP 422）、`40101` 无访问权限（HTTP 403）、`40401` 记录不存在（HTTP 404）、`50001` 服务器内部错误（HTTP 500）
- 处理动作：`POST /checkins` 对应入住；`POST /items/{id}/stock-in` 等对应出入库，均可直接用于小程序/移动端

---

## 七、卸载验证

卸载时 `Install::uninstall()` 按顺序执行：

| 检查项 | 卸载后预期 |
|--------|-----------|
| 配置组 `config_groups`（`app_id=cmspro.dormitory`） | 已删除 |
| 配置项 `config_items`（`app_cmspro_dormitory_*`） | 已删除 |
| 数据表 `app_cmspro_dormitory_*` | 13 张表全部删除 |
| `migrations` 表 | 应用迁移记录已删除 |
| 应用缓存 | `cmspro_dormitory:config:*` 已清理 |

---

## 八、目录结构

```
app/Apps/CmsproDormitory/
├── manifest.json                 # 应用元数据：菜单 / 配置组 / 权限 / 安装类
├── icon.svg                      # 应用图标
├── ServiceProvider.php           # 路由、视图命名空间、中间件别名、配置合并
├── Install.php                   # 安装 / 升级 / 卸载（迁移兜底 + 配置三向同步）
├── helpers.php                   # cmspro_dormitory_config / forget_config_cache / per_page
├── Config/dormitory.php          # 默认配置
├── Middleware/
│   ├── DormitoryApiAuth.php      # 开放 API Bearer Token 鉴权 + 宿舍权限校验
│   ├── DormitoryApiPermission.php # 开放 API 模块权限校验别名 dormitory.can
│   └── ForceJsonResponse.php     # 开放 API 强制 JSON 响应
├── Models/                       # 13 个模型
├── Services/                     # 11 个业务服务
├── Controllers/
│   ├── Admin/                    # 12 个后台控制器 + AdminBaseController
│   ├── Api/                      # 开放 API 控制器 + BaseApiController
│   └── H5/                       # H5 移动端页面控制器（H5Controller）
├── Routes/
│   ├── admin.php                 # 后台页面 + 数据接口
│   ├── api.php                   # 开放 API
│   └── h5.php                    # H5 移动端单页入口
├── Views/Admin/                  # 21 个 Blade 视图（新增 buildings/index、buildings/form）
├── Views/H5/                     # H5 移动端单页视图（index.blade.php）
├── Assets/                       # 应用静态资源目录（icons/ 等）
├── Migrations/                   # 14 个迁移文件（13 张表 + 基础字段补齐）
├── Tests/                        # DormitoryTestCase + 9 个 Feature 测试（52 个用例 / 1380 断言）
├── README.md                     # 应用说明
└── doc/                          # 特性清单 / 使用指南 / 扩展指南
```

---

## 九、常见问题

**Q1：办理入住提示「人员性别与房间性别限制不符」？**
A：房间设置了性别限制（男/女），而人员性别不匹配。请换房或在房间编辑页把性别限制改为「不限」。

**Q2：退宿后房间没有变回「空闲」？**
A：检查「应用设置 → 入住设置 → 联动房态」是否开启；联动只会在房间为「空闲/在住」之间切换，不会改动「维修/停用」房间。

**Q3：删除楼层 / 房间 / 人员 / 物品被拒绝？**
A：楼层下仍有房间、房间仍有入住记录或房间物品、人员有入住记录、物品仓库仍有库存或仍在房间中使用时，系统会拒绝删除并给出原因。请先清理下级数据或改为「停用」。

**Q4：列表每页条数在哪里改？**
A：「应用设置 → 基础设置 → 每页条数」（1-100），保存后立即生效。

**Q5：开放 API 登录返回 401？**
A：账号或密码错误、管理员账号被停用，或该管理员没有任何宿舍管理权限（`super_admin` 与拥有任意 `cmspro.dormitory.*` 权限点的角色可登录）；令牌失效请重新调用 `/api/dormitory/login`。同一 IP 每分钟最多 5 次登录请求。

**Q6：修改了 H5 访问路径或绑定域名，为什么旧的 `/h5/dormitory` 打不开了？**
A：H5 路由按当前保存的「访问模式」动态注册：路径模式只注册保存的访问路径，域名模式只注册绑定域名的根路径。请到「应用设置 → H5设置」查看预览链接或改回原路径；域名模式下需确认域名已解析到当前站点且站点根目录指向 `public/`。保存后若使用 CDN 或页面缓存，请清理缓存后再访问。

**Q7：WebOS 移动端看不到「宿舍管理」图标？**
A：需要同时满足：应用状态为启用、当前管理员的后台菜单中已授权「宿舍管理」、应用 `manifest.json` 已声明 `mobile.support=true` 且入口为 `/admin/cmspro/dormitory/mobile`。若应用是旧版本安装且数据库中的 `apps.manifest` 未同步新声明，请通过应用市场升级/重新安装应用后再刷新 WebOS 移动端应用目录。

---

## 十、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-12-23 | 初始版本 |
| 1.0.0 验收整改 | 2026-12-23 | 开放 API 强制 JSON；迁移 000013 补齐基础字段；后台视图与交互按验收报告全量修复；新增验收回归测试与 README |
| 1.0.0 楼栋管理 | 2026-12-23 | 新增楼栋管理（迁移 000014，`app_cmspro_dormitory_buildings`）：楼层列表页「楼栋管理」弹出层增删改查楼栋，楼层表单所属楼栋改为下拉选择；楼栋改名同步楼层、有楼层引用禁止删除 |
| 1.0.0 物品操作下拉 | 2026-12-23 | 物品操作列「更多」改为点击下拉菜单；调入房间、房间物品处理的房间下拉支持搜索 |
| 1.0.0 物品弹窗高度 | 2026-12-23 | 物品新增/编辑弹窗高度调整为 490px |
| 1.0.0 费用表单布局 | 2026-12-23 | 费用新增/编辑弹窗改为 1020px × 490px，入住记录/入住人员/房间支持下拉搜索，费用类型/金额/周期与应缴/实缴日期分别同行显示 |
| 1.0.0 入住表单布局 | 2026-12-23 | 办理入住/编辑弹窗改为 1020px × 490px，租金/押金/押金状态同一行显示 |
| 1.0.0 入住列表列对齐 | 2026-12-23 | 修复入住登记列表表头与数据列错位：房间列改为自适应列宽，随容器宽度伸缩 |
| 1.0.0 人员表单布局 | 2026-12-23 | 人员新增/编辑弹窗改为 1020px × 490px，姓名与性别同一行显示，其余字段两列排布 |
| 1.0.0 房间表单布局 | 2026-12-23 | 房间表单增加「房间信息」区块标题，按 楼层/房型/房间号、可住人数/性别限制、房态/排序、面积/租金/押金 同行分组排布，弹窗加宽至 1020px |
| 1.0.0 H5 移动端 | 2026-12-23 | 新增 H5 移动端 `/h5/dormitory`：管理员登录、首页概览、办理入住（人员/房间搜索选择、现场新增人员）、入住/费用/房间记录查询、退宿与标记已缴；开放 API 新增 `POST /api/dormitory/residents` 快速新增人员；新增 `H5Test` 4 个用例 |
| 1.0.0 验收整改 | 2026-12-25 | 开放 API 登录与业务接口按模块权限校验（`DormitoryApiPermission` 别名 `dormitory.can`，业务接口限流 120/分钟，无权限返回 403/40101）；设置页 `index/getSettings/update` 校验 `setting.edit`；`RoomService::syncRoomItems()` 加事务、`ItemService::assign()` 拒绝停用物品、安装迁移失败抛异常中止；H5 增加骨架屏、三类 Toast、四档响应式、触控与无障碍优化并改用本地 Layui 图标；后台视图色板/Tab/checkbox/弹窗与表格对齐修正；新增 `Assets/` 目录；补充权限、入住详情、停用物品与事务回滚用例，共 9 个 Feature 测试 51 用例 / 1269 断言 |
| 1.0.0 房间物品勾选 | 2026-12-23 | 房间新增/编辑弹层高度调整为 1020px × 500px；房间表单改为「房间信息」「房间物品」双 Tab，可分类勾选房间物品并查看库存徽标；保存时与 `room_items`、仓库库存及出入库流水联动（新勾选调入 1 件、取消勾选全部退回） |
| 1.0.0 验收整改（下拉与搜索） | 2026-12-25 | 后台所有下拉统一使用 Layui 渲染（移除 `lay-ignore`，动态选项填充后重新渲染，选房/选房型联动改 Layui select 事件）；短文案下拉容器固定 120px；11 个列表页搜索表单改为单行不换行；AJAX 错误提示解析 `responseText`；测试增至 9 个 Feature 文件 52 用例 / 1380 断言；后续修复搜索行 `overflow-x: auto` 裁剪 Layui 下拉选项问题，改为 `overflow: visible`（断言 1402） |
| 1.0.0 房间列表列宽调整 | 2026-12-25 | 房间列表「房间号」列收窄为 90px，「楼层」列放宽至 300px |
| 1.0.0 人员列表列宽调整 | 2026-12-25 | 人员列表「姓名」列收窄为 100px，「当前房间」列放宽至 300px |
| 1.0.0 入住列表列宽调整 | 2026-12-25 | 入住列表「房间」列自适应最小宽度放宽至 220px |
| 1.0.0 房间列表列对齐 | 2026-12-25 | 房间列表「楼层」列改为自适应最小宽度 300px，修复表头与数据列未对齐 |
| 1.0.0 H5 访问设置 | 2026-12-25 | 新增「应用设置 → H5设置」Tab：H5 预览链接、访问模式（路径访问 / 域名绑定）、访问路径、绑定域名；默认仍为 `/h5/dormitory`；新增 `H5AccessService` 与独立域名入口 `Routes/home.php`，设置保存支持规范化与校验 |
| 1.0.0 WebOS 移动端 | 2026-12-25 | 新增 WebOS 移动端入口 `/admin/cmspro/dormitory/mobile` 与后台移动端接口 `/api/overview`、`POST /api/fees/{id}/status`；H5 视图支持 WebOS 移动壳（`wm-navbar`、后台会话与后台 API、401 跳后台登录）；`manifest.json` 声明 `mobile`；新增 `H5AccessAndMobileTest`（8 用例），测试合计 10 个 Feature 文件 61 用例 / 1470 断言 |