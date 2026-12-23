<?php

/**
 * 宿舍管理应用 · 开放 API 路由
 *
 * 挂载信息（由 ServiceProvider::registerRoutes() 指定）：
 * - 前缀：api/dormitory
 * - 无 web 会话与 CSRF；除登录接口外均需 dormitory.auth 中间件
 * - 认证方式：Authorization: Bearer {token}（POST /api/dormitory/login 获取）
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

// ══ 二、业务接口（需 Bearer Token）════════════════════════
Route::middleware('dormitory.auth')->group(function () {
    // 当前令牌与管理员
    Route::get('/me', [AuthController::class, 'me'])->name('me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 概览统计
    Route::get('/overview', [OverviewController::class, 'summary'])->name('overview');

    // 楼层
    Route::get('/floors', [FloorController::class, 'index'])->name('floors.index');
    Route::get('/floors/{id}', [FloorController::class, 'show'])->whereNumber('id')->name('floors.show');

    // 房型
    Route::get('/room-types', [RoomTypeController::class, 'index'])->name('room-types.index');

    // 房间（详情含在住人员、联系方式与房间物品）
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/rooms/{id}', [RoomController::class, 'show'])->whereNumber('id')->name('rooms.show');

    // 人员资料（查询 + H5 快速新增人员）
    Route::get('/residents', [ResidentController::class, 'index'])->name('residents.index');
    Route::post('/residents', [ResidentController::class, 'store'])->name('residents.store');
    Route::get('/residents/{id}', [ResidentController::class, 'show'])->whereNumber('id')->name('residents.show');

    // 入住登记（查询 + 办理入住 + 办理退宿）
    Route::get('/checkins', [CheckinController::class, 'index'])->name('checkins.index');
    Route::post('/checkins', [CheckinController::class, 'store'])->name('checkins.store');
    Route::get('/checkins/{id}', [CheckinController::class, 'show'])->whereNumber('id')->name('checkins.show');
    Route::post('/checkins/{id}/checkout', [CheckinController::class, 'checkout'])->whereNumber('id')->name('checkins.checkout');

    // 费用记录（查询 + 新增 + 更新收款状态）
    Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
    Route::post('/fees', [FeeController::class, 'store'])->name('fees.store');
    Route::get('/fees/{id}', [FeeController::class, 'show'])->whereNumber('id')->name('fees.show');
    Route::post('/fees/{id}/status', [FeeController::class, 'updateStatus'])->whereNumber('id')->name('fees.status');

    // 物品分类
    Route::get('/item-categories', [ItemCategoryController::class, 'index'])->name('item-categories.index');

    // 物品台账（查询 + 入库 / 调拨 / 房间处理 / 盘点调整）
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/{id}', [ItemController::class, 'show'])->whereNumber('id')->name('items.show');
    Route::post('/items/{id}/stock-in', [ItemController::class, 'stockIn'])->whereNumber('id')->name('items.stockIn');
    Route::post('/items/{id}/assign', [ItemController::class, 'assign'])->whereNumber('id')->name('items.assign');
    Route::post('/items/{id}/room-action', [ItemController::class, 'roomAction'])->whereNumber('id')->name('items.roomAction');
    Route::post('/items/{id}/adjust', [ItemController::class, 'adjust'])->whereNumber('id')->name('items.adjust');
    Route::get('/items/{id}/movements', [ItemController::class, 'movements'])->whereNumber('id')->name('items.movements');

    // 出入库记录（全局只读）
    Route::get('/movements', [MovementController::class, 'index'])->name('movements.index');

    // 变动日志（只读）
    Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
});