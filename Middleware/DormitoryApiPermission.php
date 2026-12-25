<?php

namespace App\Apps\CmsproDormitory\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 开放 API 模块权限中间件（别名 dormitory.can）
 *
 * 用法：->middleware('dormitory.can:cmspro.dormitory.room.view')
 * 支持逗号分隔多个权限点，拥有任意一个即放行；super_admin 自动放行。
 */
class DormitoryApiPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        // Laravel 会把中间件参数按逗号拆成多个独立参数传入，这里同时兼容多参数与单参数内逗号分隔两种写法
        $codes = [];
        foreach ($permissions as $group) {
            foreach (explode(',', (string) $group) as $code) {
                $code = trim($code);
                if ($code !== '') {
                    $codes[] = $code;
                }
            }
        }

        $admin = $request->attributes->get('dormitory_admin');
        if (! $admin instanceof AdminUser) {
            $admin = AdminUser::find((int) $request->attributes->get('dormitory_admin_id', 0));
        }

        if ($admin === null) {
            return response()->json(
                ApiResponse::error(40100, '认证失败：令牌对应的管理员不存在'),
                401
            );
        }

        $isSuper = $admin->isSuperAdmin();
        $granted = $isSuper ? [] : $admin->getAllPermissions();

        foreach ($codes as $code) {
            if ($isSuper || in_array($code, $granted, true)) {
                return $next($request);
            }
        }

        return response()->json(
            ApiResponse::error(40101, '无访问权限'),
            403
        );
    }
}