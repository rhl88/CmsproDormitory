<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Apps\CmsproDormitory\Services\OverviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 宿舍管理 · WebOS 移动端入口
 *
 * 复用 H5 单页视图与后台现有 api/* 接口：
 * - 页面走后台会话（auth:admin），无需重复登录；
 * - 在 H5 视图中以 webosMobile 模式加载 WebOS 移动端组件与导航栏。
 */
class MobileController extends AdminBaseController
{
    public function __construct(
        private readonly OverviewService $overviewService
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorizeMobile();

        $user = $request->user('admin');

        return view('cmspro.dormitory::H5.index', [
            'webosMobile' => true,
            'webosAdmin' => [
                'name' => (string) ($user->name ?? ''),
                'username' => (string) ($user->username ?? ''),
            ],
        ]);
    }

    public function overview(): JsonResponse
    {
        if (! $this->canUseMobile()) {
            return $this->deny();
        }

        return $this->ok($this->overviewService->summary());
    }

    protected function authorizeMobile(): void
    {
        if (! $this->canUseMobile()) {
            abort(403, '无访问权限');
        }
    }

    protected function canUseMobile(): bool
    {
        return $this->hasPermission('cmspro.dormitory.checkin.view')
            || $this->hasPermission('cmspro.dormitory.manage');
    }
}