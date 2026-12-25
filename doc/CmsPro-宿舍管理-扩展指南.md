# CmsPro 宿舍管理扩展指南

> 版本：1.0.0 | 更新日期：2026-12-25
> 适用应用：CmsproDormitory v1.0.0+

---

## 一、概述

本指南说明**其他应用或本应用二次开发**如何调用宿舍管理应用的业务能力。本应用提供三种扩展方式：

| 方式 | 适用场景 | 是否需 use 本应用类 |
|------|---------|------------------|
| 1. 全局辅助函数 | 读取应用配置（每页条数等） | 否（函数存在性判断即可） |
| 2. Service 容器调用 | 在 PHP 中直接办理入住/退宿、物品出入库、查询统计 | 是（建议 `class_exists` 保护） |
| 3. 开放 API（HTTP） | 小程序、移动端、第三方系统跨语言调用 | 否（HTTP + Bearer Token） |

**弱依赖原则**：本应用可能未安装或未启用。接入前请先用 `class_exists` / 路由探测做保护，不可用时降级跳过，避免接入方报错。

本应用当前版本**未注册钩子**（Action / Filter），也无自定义钩子点。

---

## 二、前置检查（可选）

```php
// 探测本应用服务是否可用（类已加载 + 数据表就绪）
if (class_exists(\App\Apps\CmsproDormitory\Services\CheckinService::class)) {
    $checkin = app(\App\Apps\CmsproDormitory\Services\CheckinService::class);
    // 调用业务方法
}
```

---

## 三、Service 层调用

### 3.1 服务类清单

| Service | 职责 |
|---------|------|
| `BuildingService` | 楼栋分页（含使用楼层数）、启用选项、全部楼栋、增删改、`ensureExists()` 兜底建楼栋 |
| `FloorService` | 楼层分页、选项、增删改（保存时兜底确保楼栋记录存在） |
| `RoomTypeService` | 房型分页、选项（含 `default_rent` / `default_deposit`）、增删改 |
| `RoomService` | 房间分页、详情（在住人员 + 房间物品）、选项、增删改（支持 `item_ids` 同步房间物品）、`refreshOccupancy()`、`syncRoomItems()` |
| `ResidentService` | 人员分页（含在住筛选）、选项、增删改 |
| `CheckinService` | 入住分页、选项、详情、办理入住 / 退宿、删除、`livingByRoom()` |
| `FeeService` | 费用分页、详情、增删改 |
| `ItemCategoryService` | 物品分类分页、选项、增删改 |
| `ItemService` | 物品分页、选项、入库 / 调拨 / 房间处理 / 盘点、流水、房间物品 |
| `LogService` | 变动日志记录 `record()`、分页 `paginate()`、日期区间解析 |
| `AuthService` | 开放 API 登录签发令牌、注销、管理员资料；`canAccessDormitory()` 校验管理员是否拥有宿舍管理权限（`super_admin` 或任意 `cmspro.dormitory.` 权限点） |
| `OverviewService` | 概览统计 `summary()`：楼层/房型/房间各状态数量、床位总数/在用/可用、人员总数/在住/正常、物品种类/库存/房间在用/低库存、费用未收与已收金额；供开放 API 概览与 WebOS 移动端概览共用 |
| `H5AccessService` | H5 访问配置读取与规范化：`accessMode()`（`path`/`domain`）、`accessPath()`（默认 `h5/dormitory`）、`accessDomain()`、`domains()`、`previewUrl(?string $origin)`、`normalizePath()`、`normalizeDomain()` |

### 3.2 公共方法签名（各业务 Service 通用）

| 方法 | 签名 | 说明 |
|------|------|------|
| `paginate` | `paginate(array $filters = [], int $page = 1, int $perPage = 20): array` | 返回 `['total' => int, 'list' => array]` |
| `find` | `find(int $id): Model` | 不存在抛 `ModelNotFoundException` |
| `create` | `create(array $data): Model` | 业务校验失败抛 `InvalidArgumentException` |
| `update` | `update(int $id, array $data): Model` | 同上 |
| `delete` | `delete(int $id): void` | 存在下级数据/占用时抛 `InvalidArgumentException` |

### 3.3 业务专属方法

| 类 · 方法 | 签名 | 说明 |
|-----------|------|------|
| `FloorService::options` | `options(): array` | `id / label / building / name` |
| `FloorService::buildings` | `buildings(): array` | 启用楼栋名称列表（来自楼栋管理表） |
| `BuildingService::all` | `all(): array` | 全部楼栋（含停用，供楼层表单下拉回显） |
| `BuildingService::options` | `options(): array` | 启用楼栋下拉（`id / label / name / status`） |
| `BuildingService::ensureExists` | `ensureExists(string $name): void` | 按名称确保楼栋存在，不存在则补建 |
| `RoomTypeService::options` | `options(): array` | `id / label / capacity / default_rent / default_deposit` |
| `RoomService::detail` | `detail(int $id): Room` | 含关联在住记录与房间物品 |
| `RoomService::options` | `options(bool $onlyAvailable = false): array` | 房间下拉 |
| `RoomService::refreshOccupancy` | `refreshOccupancy(int $roomId): void` | 重算在住人数并按联动开关切换空闲/在住 |
| `RoomService::syncRoomItems` | `syncRoomItems(int $roomId, array $itemIds): array` | 按勾选物品同步房间物品：新勾选从仓库调入 1 件（`assign`），取消勾选将房间内该物品全部退回仓库（`return`）；返回 `added` / `removed` |
| `ResidentService::options` | `options(): array` | `id / label / name / gender / gender_name / phone` |
| `ResidentService::isLiving` | `isLiving(int $residentId): bool` | 是否当前在住 |
| `CheckinService::create` | `create(array $data): Checkin` | 办理入住（校验性别/容量/房态/重复入住并联动房态） |
| `CheckinService::checkout` | `checkout(int $id, array $data = []): Checkin` | 办理退宿（`checkout_date` / `deposit_status` / `remark`） |
| `CheckinService::options` | `options(bool $livingOnly = true): array` | 入住记录下拉 |
| `CheckinService::livingByRoom` | `livingByRoom(int $roomId): array` | 房间在住人员（含联系方式） |
| `ItemService::options` | `options(): array` | 物品下拉（含库存、单位、规格 `spec`、分类名 `category_name`、状态 `status`） |
| `ItemService::stockIn` | `stockIn(int $id, int $qty, string $remark = ''): Item` | 仓库入库 |
| `ItemService::assign` | `assign(int $id, int $roomId, int $qty, string $remark = ''): Item` | 仓库 → 房间 |
| `ItemService::roomAction` | `roomAction(int $id, int $roomId, int $qty, string $type, string $remark = ''): Item` | `type`：`return` / `repair` / `scrap` / `lost` |
| `ItemService::adjust` | `adjust(int $id, int $qty, string $remark = ''): Item` | 盘点调整，`qty` 可正可负 |
| `ItemService::movements` | `movements(array $filters = [], int $page = 1, int $perPage = 20): array` | 出入库流水（`item_id` / `room_id` / `type`） |
| `ItemService::roomItems` | `roomItems(int $roomId): array` | 房间内物品列表 |
| `LogService::paginate` | `paginate(array $filters = [], int $page = 1, int $perPage = 20): array` | 日志查询（`module` / `keyword` / `date_range`） |
| `LogService::record` | `record(string $module, string $action, int $targetId, string $summary): void` | 写入变动日志 |
| `AuthService::login` | `login(string $username, string $password, string $name = '开放接口'): array` | 返回含 `token`（明文）与 `admin` |
| `AuthService::revoke` | `revoke(string $plainToken): void` | 注销令牌 |
| `AuthService::adminProfile` | `adminProfile(int $adminId): ?array` | 管理员资料 |

### 3.4 调用示例

```php
use App\Apps\CmsproDormitory\Services\CheckinService;
use App\Apps\CmsproDormitory\Services\ItemService;

try {
    // 为其他业务（如门禁/考勤）办理入住
    $checkin = app(CheckinService::class)->create([
        'resident_id' => 12,
        'room_id' => 3,
        'checkin_date' => '2026-12-23',
    ]);

    // 从仓库调拨 1 台空调到该房间
    app(ItemService::class)->assign(5, 3, 1, '其他应用联动调拨');
} catch (\InvalidArgumentException $e) {
    // 业务校验失败（人员已在住、房间已满、性别不符、库存不足等），message 可直接展示
}
```

---

## 四、开放 API

适合非 PHP 调用方（小程序 / H5 / 第三方系统），完整接口清单见《使用指南》第六章。要点：

- 登录：`POST /api/dormitory/login`（后台管理员账号密码，须为 `super_admin` 或拥有任意 `cmspro.dormitory.` 权限点，否则 401 / `40001`），取 `data.token`
- 认证头：`Authorization: Bearer {token}`；业务接口限流 120 次/分钟（登录 5 次/分钟）
- 权限：每个业务接口经 `dormitory.can` 中间件按模块校验权限点（如 `checkin.create`、`item.stock`、`log.view`），无权或令牌失效后返回 HTTP 403 / `40101`；新增开放 API 路由时须在 `Routes/api.php` 对应路由追加 `->middleware('dormitory.can:cmspro.dormitory.xxx')`
- 响应：`{code, message, data, timestamp}`，`code=0` 成功
- 写操作：办理入住 `POST /api/dormitory/checkins`；退宿 `POST /api/dormitory/checkins/{id}/checkout`；快速新增人员 `POST /api/dormitory/residents`（H5 现场登记使用）；费用 `POST /api/dormitory/fees`、`/fees/{id}/status`；物品 `/items/{id}/stock-in|assign|room-action|adjust`
- H5 移动端：应用内置单页 `/h5/dormitory`（`Routes/h5.php` + `Controllers/H5/H5Controller.php` + `Views/H5/index.blade.php`），引用本地 Layui CSS 图标字体（不依赖外部 CDN），含骨架屏、三类 Toast、四档响应式断点与无障碍语义；按需可仿照其方式用开放 API 自建前端页面

---

## 五、辅助函数

| 函数 | 签名 | 返回 | 说明 |
|------|------|------|------|
| `cmspro_dormitory_config` | `(string $key, mixed $default = null)` | `mixed` | 读取应用配置（优先 `config_items`，回退 `Config/dormitory.php`，带缓存） |
| `cmspro_dormitory_forget_config_cache` | `(array $keys)` | `void` | 清理指定配置键缓存 |
| `cmspro_dormitory_per_page` | `()` | `int` | 后台列表每页条数（1-100，非法值回退 20） |

```php
// 读取库存预警值
$warn = (int) cmspro_dormitory_config('low_stock_warn', 0);
```

---

## 六、模型引用

全部模型位于 `App\Apps\CmsproDormitory\Models\`，继承 `App\Models\BaseModel`（时间字段 `create_time` / `update_time`）：

| 模型 | 表 | 关键关联 / 常量 |
|------|----|----------------|
| `Building` | `app_cmspro_dormitory_buildings` | `floors()`（按 `name` = `floors.building` 关联）；`STATUS_ENABLED=1`、`STATUS_DISABLED=0` |
| `Floor` | `app_cmspro_dormitory_floors` | `rooms()` hasMany Room |
| `RoomType` | `app_cmspro_dormitory_room_types` | `rooms()` |
| `Room` | `app_cmspro_dormitory_rooms` | `floor()`、`roomType()`（序列化为 `floor` / `room_type`）、`checkins()`、`roomItems()`；常量见特性清单 4.3 |
| `Resident` | `app_cmspro_dormitory_residents` | `checkins()`；`GENDER_*`、`STATUS_*` |
| `Checkin` | `app_cmspro_dormitory_checkins` | `resident()`、`room()`；`STATUS_LIVING/CHECKED_OUT`、`DEPOSIT_*` |
| `FeeRecord` | `app_cmspro_dormitory_fee_records` | `resident()`、`room()`、`checkin()`；`TYPE_*`、`STATUS_*` |
| `ItemCategory` | `app_cmspro_dormitory_item_categories` | `items()` |
| `Item` | `app_cmspro_dormitory_items` | `category()`、`roomItems()`；`STATUS_ENABLED/DISABLED` |
| `RoomItem` | `app_cmspro_dormitory_room_items` | `room()`、`item()`；`STATUS_ENABLED=1`、`STATUS_DISABLED=0`（`status` 字段，默认 1） |
| `ItemMovement` | `app_cmspro_dormitory_item_movements` | `item()`、`room()`；`TYPE_*`；`STATUS_NORMAL=1`、`STATUS_VOID=0`（`status` 字段，默认 1）；`update_time` 为更新时间字段 |
| `ChangeLog` | `app_cmspro_dormitory_change_logs` | `moduleOptions()`、`actionName()`；`STATUS_NORMAL=1`、`STATUS_HIDDEN=0`（`status` 字段，默认 1）；`update_time` 为更新时间字段 |
| `ApiToken` | `app_cmspro_dormitory_api_tokens` | `admin()`；`generateToken()`、`findValidToken()` |

---

## 七、注意事项

1. **事务与并发**：物品出入库与入住退宿已在 Service 内部使用事务与行锁，调用方不要在外层重复包事务，直接调用 Service 方法即可；捕获 `InvalidArgumentException` 展示 `getMessage()`。
2. **数据隔离**：查询本应用数据请通过上述模型/Service，不要直接写 SQL 拼表名；表前缀固定为 `app_cmspro_dormitory_`。
3. **配置缓存**：直接修改 `config_items` 后需调用 `cmspro_dormitory_forget_config_cache(['per_page', ...])`，否则 1 小时内读到旧值。
4. **开放 API 令牌**：令牌启用/停用由 `ApiToken::status` 控制，删除令牌即失效；令牌只存哈希，明文仅在登录响应中出现一次，无法回查。
5. **不依赖框架核心**：接入方不要依赖本应用的内部控制器或视图，扩展协作请使用 Service、辅助函数与开放 API。
6. **日期格式**：接口与模型日期统一 `Y-m-d`、日期时间统一 `Y-m-d H:i:s`，勿传 ISO 8601 字符串。

---

## 八、版本与更新日志

| 版本 | 日期 | 更新人 | 说明 |
|------|------|--------|------|
| 1.0.0 | 2026-12-23 | 开发团队 | 初始版本 |
| 1.0.0 验收整改 | 2026-12-23 | 开发团队 | 迁移 000013 为 `room_items` / `item_movements` / `change_logs` 补齐 `status`（及后两者 `update_time`）并补充模型常量；开放 API 增加强制 JSON 中间件；新增验收回归测试与 README |
| 1.0.0 楼栋管理 | 2026-12-23 | 开发团队 | 新增 `Building` 模型与 `BuildingService`（迁移 000014 建 `app_cmspro_dormitory_buildings`）；`FloorService::buildings()` 改由楼栋管理表提供启用楼栋；楼层保存兜底建楼栋；变动日志新增 `building` 模块 |
| 1.0.0 H5 移动端 | 2026-12-23 | 开发团队 | 新增 H5 单页 `/h5/dormitory`（`Routes/h5.php`、`Controllers/H5/H5Controller.php`、`Views/H5/index.blade.php`），通过开放 API 完成登录、概览、办理入住、记录查询、退宿与标记已缴；开放 API 新增 `POST /api/dormitory/residents` 快速新增人员；新增 `H5Test` 用例 |
| 1.0.0 房间物品勾选 | 2026-12-23 | 开发团队 | 新增 `RoomService::syncRoomItems()` 与后台接口 `GET /admin/cmspro/dormitory/api/rooms/item-options`；`RoomController::store/update` 支持 `sync_items` + `item_ids[]`；`ItemService::options()` 增补 `spec` / `category_name` / `status`；房间表单改为双 Tab 并支持物品勾选与库存流水联动 |
| 1.0.0 验收整改 | 2026-12-25 | 开发团队 | 开放 API 登录校验宿舍权限并新增 `DormitoryApiPermission`（别名 `dormitory.can`）按模块鉴权、业务接口限流 120/1；设置页补齐 `setting.edit` 权限校验；`RoomService::syncRoomItems()` 事务化、`ItemService::assign()` 拒绝停用物品、`Install` 迁移失败抛异常；H5 骨架屏/Toast/响应式/无障碍优化；新增 `Assets/` 与权限、入住详情、停用物品、事务回滚测试 |
| 1.0.0 验收整改（下拉与搜索） | 2026-12-25 | 开发团队 | 后台视图按 U39/U63/U64/U65 全量整改：所有 `<select>` 统一 Layui 渲染（无 `lay-ignore`），动态填充后 `form.render('select', ...)`，选房/选房型联动改 `form.on('select(...)')`；短下拉容器固定 120px；11 个列表页搜索表单单行 flex 不换行；AJAX 错误回调解析 `responseText`；新增回归测试（9 个 Feature 文件 52 用例 / 1380 断言）；后续修复搜索行 `overflow-x: auto` 裁剪 Layui 下拉选项问题，改为 `overflow: visible`（断言 1402） |
| 1.0.0 H5 访问设置与 WebOS 移动端 | 2026-12-25 | 开发团队 | 新增 `H5AccessService`（H5 访问模式/路径/域名规范化与预览地址）、`Controllers/Home/H5Controller` + `Routes/home.php`（域名绑定根路径入口）；`manifest.json` 新增 `h5_settings` 配置组与 `mobile` 声明，`Install` 配置键与 `Config/dormitory.php` 补齐默认值；`ServiceProvider` 按配置动态注册 H5 路由；`SettingController` 支持 H5 配置校验规范化与缺失配置组补建；新增 `OverviewService` 供开放 API 与移动端概览共用；新增 `Controllers/Admin/MobileController`（`/mobile`、`/api/overview`）与 `FeeController::updateStatus()`（`POST /api/fees/{id}/status`）；H5 视图支持 `webosMobile` 模式（WebOS 移动壳、后台会话与后台 API 适配）；新增 `H5AccessAndMobileTest` 8 用例 |