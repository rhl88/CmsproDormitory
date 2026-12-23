<?php

namespace App\Apps\CmsproDormitory\Controllers\H5;

use App\Http\Controllers\Controller;

/**
 * 宿舍管理 · H5 移动端
 *
 * 仅返回移动端单页视图，页面通过开放 API（Bearer Token）完成登录、
 * 办理入住与入住/费用/房间记录查询，不依赖后台会话。
 */
class H5Controller extends Controller
{
    public function index()
    {
        return view('cmspro.dormitory::H5.index');
    }
}