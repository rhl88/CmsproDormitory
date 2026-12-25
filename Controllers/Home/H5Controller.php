<?php

namespace App\Apps\CmsproDormitory\Controllers\Home;

use App\Http\Controllers\Controller;

/**
 * 宿舍管理 · H5 独立域名入口
 *
 * 当 H5 设置为「域名绑定」模式时，由框架或应用 ServiceProvider
 * 将绑定域名的根路径映射到该控制器，返回 H5 单页。
 */
class H5Controller extends Controller
{
    public function index()
    {
        return view('cmspro.dormitory::H5.index');
    }
}