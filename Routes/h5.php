<?php

/**
 * 宿舍管理应用 · H5 移动端路由
 *
 * 挂载信息（由 ServiceProvider::registerRoutes() 指定）：
 * - 前缀：h5/dormitory
 * - 中间件：['web']
 *
 * H5 页面本身公开访问，页面内通过开放 API（/api/dormitory/*）登录并携带 Bearer Token 操作。
 */

use App\Apps\CmsproDormitory\Controllers\H5\H5Controller;
use Illuminate\Support\Facades\Route;

Route::get('/', [H5Controller::class, 'index'])->name('h5.index');