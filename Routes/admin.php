<?php

/**
 * 宿舍管理应用 · 后台管理端路由
 *
 * 挂载信息（由 ServiceProvider::registerRoutes() 指定）：
 * - 前缀：admin/cmspro/dormitory
 * - 中间件：['web', 'auth:admin', 'permission:admin']
 *
 * 组织约定：
 * - 页面路由直接挂在根，返回 Blade 视图（由后台菜单 iframe 加载）
 * - 数据接口统一放到 api/ 子前缀下，返回 JSON
 * - 路由参数带类型约束 whereNumber，避免与静态路径冲突
 */

use App\Apps\CmsproDormitory\Controllers\Admin\BuildingController;
use App\Apps\CmsproDormitory\Controllers\Admin\CheckinController;
use App\Apps\CmsproDormitory\Controllers\Admin\FeeController;
use App\Apps\CmsproDormitory\Controllers\Admin\FloorController;
use App\Apps\CmsproDormitory\Controllers\Admin\ItemCategoryController;
use App\Apps\CmsproDormitory\Controllers\Admin\ItemController;
use App\Apps\CmsproDormitory\Controllers\Admin\LogController;
use App\Apps\CmsproDormitory\Controllers\Admin\MovementController;
use App\Apps\CmsproDormitory\Controllers\Admin\MobileController;
use App\Apps\CmsproDormitory\Controllers\Admin\ResidentController;
use App\Apps\CmsproDormitory\Controllers\Admin\RoomController;
use App\Apps\CmsproDormitory\Controllers\Admin\RoomTypeController;
use App\Apps\CmsproDormitory\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

// ══ 一、页面路由（返回视图，由后台菜单 iframe 加载）══════════════
Route::get('/floors', [FloorController::class, 'index'])->name('floors.index');
Route::get('/floors/form', [FloorController::class, 'form'])->name('floors.form');

// 楼栋管理（楼层页「楼栋管理」按钮弹出层页面，不占后台菜单）
Route::get('/buildings', [BuildingController::class, 'index'])->name('buildings.index');
Route::get('/buildings/form', [BuildingController::class, 'form'])->name('buildings.form');

Route::get('/room-types', [RoomTypeController::class, 'index'])->name('room-types.index');
Route::get('/room-types/form', [RoomTypeController::class, 'form'])->name('room-types.form');

Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/rooms/form', [RoomController::class, 'form'])->name('rooms.form');

Route::get('/residents', [ResidentController::class, 'index'])->name('residents.index');
Route::get('/residents/form', [ResidentController::class, 'form'])->name('residents.form');

Route::get('/checkins', [CheckinController::class, 'index'])->name('checkins.index');
Route::get('/checkins/form', [CheckinController::class, 'form'])->name('checkins.form');

Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
Route::get('/fees/form', [FeeController::class, 'form'])->name('fees.form');

Route::get('/item-categories', [ItemCategoryController::class, 'index'])->name('item-categories.index');
Route::get('/item-categories/form', [ItemCategoryController::class, 'form'])->name('item-categories.form');

Route::get('/items', [ItemController::class, 'index'])->name('items.index');
Route::get('/items/form', [ItemController::class, 'form'])->name('items.form');

Route::get('/movements', [MovementController::class, 'index'])->name('movements.index');

Route::get('/logs', [LogController::class, 'index'])->name('logs.index');

Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');

// WebOS 移动端入口（复用后台会话与既有 api/* 接口）
Route::get('/mobile', [MobileController::class, 'index'])->name('mobile.index');

// ══ 二、数据接口路由（返回 JSON）══════════════════════════════
Route::prefix('api')->name('api.')->group(function () {
    // ── 楼层管理 ──
    Route::get('/floors', [FloorController::class, 'list'])->name('floors.list');
    Route::post('/floors', [FloorController::class, 'store'])->name('floors.store');
    Route::post('/floors/batch-delete', [FloorController::class, 'batchDelete'])->name('floors.batchDelete');
    Route::get('/floors/options', [FloorController::class, 'options'])->name('floors.options');
    Route::get('/floors/{id}', [FloorController::class, 'show'])->whereNumber('id')->name('floors.show');
    Route::put('/floors/{id}', [FloorController::class, 'update'])->whereNumber('id')->name('floors.update');
    Route::delete('/floors/{id}', [FloorController::class, 'destroy'])->whereNumber('id')->name('floors.destroy');

    // ── 楼栋管理（楼层页弹出层使用）──
    Route::get('/buildings', [BuildingController::class, 'list'])->name('buildings.list');
    Route::post('/buildings', [BuildingController::class, 'store'])->name('buildings.store');
    Route::get('/buildings/options', [BuildingController::class, 'options'])->name('buildings.options');
    Route::get('/buildings/{id}', [BuildingController::class, 'show'])->whereNumber('id')->name('buildings.show');
    Route::put('/buildings/{id}', [BuildingController::class, 'update'])->whereNumber('id')->name('buildings.update');
    Route::delete('/buildings/{id}', [BuildingController::class, 'destroy'])->whereNumber('id')->name('buildings.destroy');

    // ── 房型管理（单间/双人间/四人间等，可自定义）──
    Route::get('/room-types', [RoomTypeController::class, 'list'])->name('room-types.list');
    Route::post('/room-types', [RoomTypeController::class, 'store'])->name('room-types.store');
    Route::post('/room-types/batch-delete', [RoomTypeController::class, 'batchDelete'])->name('room-types.batchDelete');
    Route::get('/room-types/options', [RoomTypeController::class, 'options'])->name('room-types.options');
    Route::get('/room-types/{id}', [RoomTypeController::class, 'show'])->whereNumber('id')->name('room-types.show');
    Route::put('/room-types/{id}', [RoomTypeController::class, 'update'])->whereNumber('id')->name('room-types.update');
    Route::delete('/room-types/{id}', [RoomTypeController::class, 'destroy'])->whereNumber('id')->name('room-types.destroy');

    // ── 房间管理 ──
    Route::get('/rooms', [RoomController::class, 'list'])->name('rooms.list');
    Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::post('/rooms/batch-delete', [RoomController::class, 'batchDelete'])->name('rooms.batchDelete');
    Route::get('/rooms/options', [RoomController::class, 'options'])->name('rooms.options');
    Route::get('/rooms/item-options', [RoomController::class, 'itemOptions'])->name('rooms.itemOptions');
    Route::get('/rooms/{id}', [RoomController::class, 'show'])->whereNumber('id')->name('rooms.show');
    Route::put('/rooms/{id}', [RoomController::class, 'update'])->whereNumber('id')->name('rooms.update');
    Route::delete('/rooms/{id}', [RoomController::class, 'destroy'])->whereNumber('id')->name('rooms.destroy');

    // ── 人员资料 ──
    Route::get('/residents', [ResidentController::class, 'list'])->name('residents.list');
    Route::post('/residents', [ResidentController::class, 'store'])->name('residents.store');
    Route::post('/residents/batch-delete', [ResidentController::class, 'batchDelete'])->name('residents.batchDelete');
    Route::get('/residents/options', [ResidentController::class, 'options'])->name('residents.options');
    Route::get('/residents/{id}', [ResidentController::class, 'show'])->whereNumber('id')->name('residents.show');
    Route::put('/residents/{id}', [ResidentController::class, 'update'])->whereNumber('id')->name('residents.update');
    Route::delete('/residents/{id}', [ResidentController::class, 'destroy'])->whereNumber('id')->name('residents.destroy');

    // ── 入住登记 ──
    Route::get('/checkins', [CheckinController::class, 'list'])->name('checkins.list');
    Route::post('/checkins', [CheckinController::class, 'store'])->name('checkins.store');
    Route::post('/checkins/batch-delete', [CheckinController::class, 'batchDelete'])->name('checkins.batchDelete');
    Route::get('/checkins/options', [CheckinController::class, 'options'])->name('checkins.options');
    Route::get('/checkins/{id}', [CheckinController::class, 'show'])->whereNumber('id')->name('checkins.show');
    Route::put('/checkins/{id}', [CheckinController::class, 'update'])->whereNumber('id')->name('checkins.update');
    Route::post('/checkins/{id}/checkout', [CheckinController::class, 'checkout'])->whereNumber('id')->name('checkins.checkout');
    Route::delete('/checkins/{id}', [CheckinController::class, 'destroy'])->whereNumber('id')->name('checkins.destroy');

    // ── 费用记录（押金 / 租金 / 水电 / 其他）──
    Route::get('/fees', [FeeController::class, 'list'])->name('fees.list');
    Route::post('/fees', [FeeController::class, 'store'])->name('fees.store');
    Route::post('/fees/batch-delete', [FeeController::class, 'batchDelete'])->name('fees.batchDelete');
    Route::get('/fees/{id}', [FeeController::class, 'show'])->whereNumber('id')->name('fees.show');
    Route::put('/fees/{id}', [FeeController::class, 'update'])->whereNumber('id')->name('fees.update');
    Route::post('/fees/{id}/status', [FeeController::class, 'updateStatus'])->whereNumber('id')->name('fees.status');
    Route::delete('/fees/{id}', [FeeController::class, 'destroy'])->whereNumber('id')->name('fees.destroy');

    // ── 物品分类 ──
    Route::get('/item-categories', [ItemCategoryController::class, 'list'])->name('item-categories.list');
    Route::post('/item-categories', [ItemCategoryController::class, 'store'])->name('item-categories.store');
    Route::post('/item-categories/batch-delete', [ItemCategoryController::class, 'batchDelete'])->name('item-categories.batchDelete');
    Route::get('/item-categories/options', [ItemCategoryController::class, 'options'])->name('item-categories.options');
    Route::get('/item-categories/{id}', [ItemCategoryController::class, 'show'])->whereNumber('id')->name('item-categories.show');
    Route::put('/item-categories/{id}', [ItemCategoryController::class, 'update'])->whereNumber('id')->name('item-categories.update');
    Route::delete('/item-categories/{id}', [ItemCategoryController::class, 'destroy'])->whereNumber('id')->name('item-categories.destroy');

    // ── 物品台账（含入库 / 调拨 / 房间处理 / 盘点调整）──
    Route::get('/items', [ItemController::class, 'list'])->name('items.list');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::post('/items/batch-delete', [ItemController::class, 'batchDelete'])->name('items.batchDelete');
    Route::get('/items/options', [ItemController::class, 'options'])->name('items.options');
    Route::get('/items/{id}', [ItemController::class, 'show'])->whereNumber('id')->name('items.show');
    Route::put('/items/{id}', [ItemController::class, 'update'])->whereNumber('id')->name('items.update');
    Route::delete('/items/{id}', [ItemController::class, 'destroy'])->whereNumber('id')->name('items.destroy');
    Route::post('/items/{id}/stock-in', [ItemController::class, 'stockIn'])->whereNumber('id')->name('items.stockIn');
    Route::post('/items/{id}/assign', [ItemController::class, 'assign'])->whereNumber('id')->name('items.assign');
    Route::post('/items/{id}/room-action', [ItemController::class, 'roomAction'])->whereNumber('id')->name('items.roomAction');
    Route::post('/items/{id}/adjust', [ItemController::class, 'adjust'])->whereNumber('id')->name('items.adjust');
    Route::get('/items/{id}/movements', [ItemController::class, 'movements'])->whereNumber('id')->name('items.movements');

    // ── 出入库记录（只读）──
    Route::get('/movements', [MovementController::class, 'list'])->name('movements.list');

    // ── 变动日志（只读）──
    Route::get('/logs', [LogController::class, 'list'])->name('logs.list');

    // ── 应用设置 ──
    Route::get('/settings', [SettingController::class, 'getSettings'])->name('settings.get');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    // ── WebOS 移动端概览 ──
    Route::get('/overview', [MobileController::class, 'overview'])->name('overview');
});