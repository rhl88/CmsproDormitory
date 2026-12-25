<?php

/**
 * 宿舍管理应用 · 开放 API 路由
 *
 * 挂载信息（由 ServiceProvider::registerRoutes() 指定）：
 * - 前缀：api/dormitory
 * - 无 web 会话与 CSRF；除登录接口外均需 dormitory.auth 中间件
 * - 认证方式：Authorization: Bearer {token}（POST /api/dormitory/login 获取）
 * - 权限校验：登录时校验任意宿舍管理权限；业务接口按模块校验 dormitory.can（super_admin 自动放行）
 * - 响应结构：{ code, message, data, timestamp }（code=0 成功）
 */

use App\Apps\CmsproDormitory\Controllers\Api\AuthController;
use App\Apps\CmsproDormitory\Controllers\Api\CheckinController;
use App\Apps\CmsproDormitory\Controllers\Api\FeeController;
use App\Apps\CmsproDormitory\Controllers\Api\FloorController;
use App\Apps\CmsproDormitory\Controllers\Api\ItemCategoryController;
use App\Apps\CmsproDormitory\Controllers\Api\ItemController;
use App\Apps\CmsproDormitory\Controllers\Api\LogController;
use App\Apps\CmsproDormitory\Controllers\Api\MovementController;
use App\Apps\CmsproDormitory\Controllers\Api\OverviewController;
use App\Apps\CmsproDormitory\Controllers\Api\ResidentController;
use App\Apps\CmsproDormitory\Controllers\Api\RoomController;
use App\Apps\CmsproDormitory\Controllers\Api\RoomTypeController;
use Illuminate\Support\Facades\Route;

// ══ 一、认证（无需令牌）══════════════════════════════════════
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login');

// ══ 二、业务接口（需 Bearer Token + 模块权限）════════════════
Route::middleware(['dormitory.auth', 'throttle:120,1'])->group(function () {
    // 当前令牌与管理员
    Route::get('/me', [AuthController::class, 'me'])->name('me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 概览统计（拥有任意宿舍查看权限或总权限即可）
    Route::get('/overview', [OverviewController::class, 'summary'])
        ->middleware('dormitory.can:cmspro.dormitory.manage,cmspro.dormitory.floor.view,cmspro.dormitory.room.view,cmspro.dormitory.resident.view,cmspro.dormitory.checkin.view,cmspro.dormitory.fee.view,cmspro.dormitory.item.view,cmspro.dormitory.movement.view,cmspro.dormitory.log.view,cmspro.dormitory.roomtype.view,cmspro.dormitory.itemcategory.view')
        ->name('overview');

    // 楼层
    Route::get('/floors', [FloorController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.floor.view')
        ->name('floors.index');
    Route::get('/floors/{id}', [FloorController::class, 'show'])
        ->middleware('dormitory.can:cmspro.dormitory.floor.view')
        ->whereNumber('id')
        ->name('floors.show');

    // 房型
    Route::get('/room-types', [RoomTypeController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.roomtype.view')
        ->name('room-types.index');

    // 房间（详情含在住人员、联系方式与房间物品）
    Route::get('/rooms', [RoomController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.room.view')
        ->name('rooms.index');
    Route::get('/rooms/{id}', [RoomController::class, 'show'])
        ->middleware('dormitory.can:cmspro.dormitory.room.view')
        ->whereNumber('id')
        ->name('rooms.show');

    // 人员资料（查询 + H5 快速新增人员）
    Route::get('/residents', [ResidentController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.resident.view')
        ->name('residents.index');
    Route::post('/residents', [ResidentController::class, 'store'])
        ->middleware('dormitory.can:cmspro.dormitory.resident.create')
        ->name('residents.store');
    Route::get('/residents/{id}', [ResidentController::class, 'show'])
        ->middleware('dormitory.can:cmspro.dormitory.resident.view')
        ->whereNumber('id')
        ->name('residents.show');

    // 入住登记（查询 + 办理入住 + 办理退宿）
    Route::get('/checkins', [CheckinController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.checkin.view')
        ->name('checkins.index');
    Route::post('/checkins', [CheckinController::class, 'store'])
        ->middleware('dormitory.can:cmspro.dormitory.checkin.create')
        ->name('checkins.store');
    Route::get('/checkins/{id}', [CheckinController::class, 'show'])
        ->middleware('dormitory.can:cmspro.dormitory.checkin.view')
        ->whereNumber('id')
        ->name('checkins.show');
    Route::post('/checkins/{id}/checkout', [CheckinController::class, 'checkout'])
        ->middleware('dormitory.can:cmspro.dormitory.checkin.update')
        ->whereNumber('id')
        ->name('checkins.checkout');

    // 费用记录（查询 + 新增 + 更新收款状态）
    Route::get('/fees', [FeeController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.fee.view')
        ->name('fees.index');
    Route::post('/fees', [FeeController::class, 'store'])
        ->middleware('dormitory.can:cmspro.dormitory.fee.create')
        ->name('fees.store');
    Route::get('/fees/{id}', [FeeController::class, 'show'])
        ->middleware('dormitory.can:cmspro.dormitory.fee.view')
        ->whereNumber('id')
        ->name('fees.show');
    Route::post('/fees/{id}/status', [FeeController::class, 'updateStatus'])
        ->middleware('dormitory.can:cmspro.dormitory.fee.update')
        ->whereNumber('id')
        ->name('fees.status');

    // 物品分类
    Route::get('/item-categories', [ItemCategoryController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.itemcategory.view')
        ->name('item-categories.index');

    // 物品台账（查询 + 入库 / 调拨 / 房间处理 / 盘点调整）
    Route::get('/items', [ItemController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.item.view')
        ->name('items.index');
    Route::get('/items/{id}', [ItemController::class, 'show'])
        ->middleware('dormitory.can:cmspro.dormitory.item.view')
        ->whereNumber('id')
        ->name('items.show');
    Route::post('/items/{id}/stock-in', [ItemController::class, 'stockIn'])
        ->middleware('dormitory.can:cmspro.dormitory.item.stock')
        ->whereNumber('id')
        ->name('items.stockIn');
    Route::post('/items/{id}/assign', [ItemController::class, 'assign'])
        ->middleware('dormitory.can:cmspro.dormitory.item.stock')
        ->whereNumber('id')
        ->name('items.assign');
    Route::post('/items/{id}/room-action', [ItemController::class, 'roomAction'])
        ->middleware('dormitory.can:cmspro.dormitory.item.stock')
        ->whereNumber('id')
        ->name('items.roomAction');
    Route::post('/items/{id}/adjust', [ItemController::class, 'adjust'])
        ->middleware('dormitory.can:cmspro.dormitory.item.stock')
        ->whereNumber('id')
        ->name('items.adjust');
    Route::get('/items/{id}/movements', [ItemController::class, 'movements'])
        ->middleware('dormitory.can:cmspro.dormitory.movement.view')
        ->whereNumber('id')
        ->name('items.movements');

    // 出入库记录（全局只读）
    Route::get('/movements', [MovementController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.movement.view')
        ->name('movements.index');

    // 变动日志（只读）
    Route::get('/logs', [LogController::class, 'index'])
        ->middleware('dormitory.can:cmspro.dormitory.log.view')
        ->name('logs.index');
});