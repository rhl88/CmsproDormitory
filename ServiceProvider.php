<?php

namespace App\Apps\CmsproDormitory;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * 宿舍管理应用 · 服务提供者
 *
 * 职责：
 * 1. 应用级 helpers.php 加载（register 阶段 require_once）
 * 2. 应用配置合并（Config/dormitory.php → config('apps.cmspro.dormitory')）
 * 3. 后台路由（admin 终端）与开放 API 路由注册
 * 4. 视图命名空间注册（cmspro.dormitory:: → Views/）
 * 5. 开放 API 认证中间件别名注册（dormitory.auth）
 */
class ServiceProvider extends BaseServiceProvider
{
    /**
     * 应用根目录相对路径（基于 base_path()）
     */
    private const APP_PATH = 'app/Apps/CmsproDormitory';

    /**
     * 应用 ID（用于配置 code 前缀推导）
     */
    private const APP_ID = 'cmspro.dormitory';

    /**
     * 应用配置命名空间（config('apps.cmspro.dormitory.*')）
     */
    private const CONFIG_KEY = 'apps.cmspro.dormitory';

    /**
     * 视图命名空间（view('cmspro.dormitory::Admin.rooms.index')）
     */
    private const VIEW_NAMESPACE = 'cmspro.dormitory';

    /**
     * 注册阶段
     *
     * 只做「绑定」不做「执行」：加载辅助函数、合并默认配置。
     */
    public function register(): void
    {
        $helpers = base_path(self::APP_PATH . '/helpers.php');
        if (file_exists($helpers)) {
            require_once $helpers;
        }

        $this->mergeConfigFrom(
            base_path(self::APP_PATH . '/Config/dormitory.php'),
            self::CONFIG_KEY
        );
    }

    /**
     * 启动阶段
     */
    public function boot(): void
    {
        $this->registerMiddlewareAlias();
        $this->registerRoutes();
        $this->loadViews();
    }

    /**
     * 注册开放 API 认证中间件别名
     *
     * dormitory.auth：验证 Bearer Token（绑定后台管理员），注入 dormitory_admin_id
     * dormitory.json：开放 API 强制 JSON 请求（校验失败返回 422 JSON，而非 302 重定向）
     */
    protected function registerMiddlewareAlias(): void
    {
        $router = $this->app->make(\Illuminate\Routing\Router::class);
        $router->aliasMiddleware(
            'dormitory.auth',
            \App\Apps\CmsproDormitory\Middleware\DormitoryApiAuth::class
        );
        $router->aliasMiddleware(
            'dormitory.json',
            \App\Apps\CmsproDormitory\Middleware\ForceJsonResponse::class
        );
        $router->aliasMiddleware(
            'dormitory.can',
            \App\Apps\CmsproDormitory\Middleware\DormitoryApiPermission::class
        );
    }

    /**
     * 注册全部路由
     *
     * 后台管理端：['web', 'auth:admin', 'permission:admin']，前缀 /admin/cmspro/dormitory
     * 开放 API：不需要 web 会话与 CSRF，登录接口签发 Bearer Token 后由 dormitory.auth 校验
     */
    protected function registerRoutes(): void
    {
        Route::prefix('admin/cmspro/dormitory')
            ->namespace('App\Apps\CmsproDormitory\Controllers\Admin')
            ->middleware(['web', 'auth:admin', 'permission:admin'])
            ->group(base_path(self::APP_PATH . '/Routes/admin.php'));

        Route::prefix('api/dormitory')
            ->namespace('App\Apps\CmsproDormitory\Controllers\Api')
            ->middleware(['dormitory.json'])
            ->group(base_path(self::APP_PATH . '/Routes/api.php'));

        // H5 移动端单页（公开访问，数据交互走开放 API）
        Route::prefix('h5/dormitory')
            ->namespace('App\Apps\CmsproDormitory\Controllers\H5')
            ->middleware(['web'])
            ->group(base_path(self::APP_PATH . '/Routes/h5.php'));
    }

    /**
     * 注册视图命名空间
     *
     * 注册后可通过 view('cmspro.dormitory::Admin.rooms.index') 访问
     * app/Apps/CmsproDormitory/Views/Admin/rooms/index.blade.php。
     */
    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path(self::APP_PATH . '/Views'),
            self::VIEW_NAMESPACE
        );
    }
}