<?php

/**
 * 宿舍管理应用 · H5 独立域名前端路由
 *
 * 挂载信息：
 * - 域名绑定模式下由框架 / 应用 ServiceProvider 按绑定域名注册
 * - 路径：/
 * - 控制器：Controllers\Home\H5Controller
 */

use App\Apps\CmsproDormitory\Controllers\Home\H5Controller;
use Illuminate\Support\Facades\Route;

Route::get('/', [H5Controller::class, 'index']);