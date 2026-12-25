<?php

namespace App\Apps\CmsproDormitory\Middleware;

use App\Apps\CmsproDormitory\Models\ApiToken;
use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 开放 API 认证中间件（别名 dormitory.auth）
 *
 * 通过 Authorization: Bearer {token} 校验令牌，验证成功后把管理员 ID
 * 注入 $request->attributes（键名 dormitory_admin_id），供控制器与日志服务使用。
 */
class DormitoryApiAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = (string) $request->headers->get('Authorization', '');

        if ($authHeader === '' || ! str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(
                ApiResponse::error(40100, '认证失败：缺少有效的 Bearer Token'),
                401
            );
        }

        $plainToken = trim(substr($authHeader, 7));

        if ($plainToken === '') {
            return response()->json(
                ApiResponse::error(40100, '认证失败：Token 不能为空'),
                401
            );
        }

        $token = ApiToken::findValidToken($plainToken);

        if ($token === null) {
            return response()->json(
                ApiResponse::error(40100, '认证失败：Token 无效、已过期或已被禁用'),
                401
            );
        }

        $admin = $token->admin;
        if ($admin === null || ! app(\App\Apps\CmsproDormitory\Services\AuthService::class)->canAccessDormitory($admin)) {
            return response()->json(
                ApiResponse::error(40101, '无访问权限'),
                403
            );
        }

        // 记录最近使用时间（失败不影响请求）
        try {
            $token->last_used_at = now();
            $token->save();
        } catch (\Throwable $e) {
            // 忽略
        }

        $request->attributes->set('dormitory_admin_id', (int) $token->admin_id);
        $request->attributes->set('dormitory_token_id', (int) $token->id);
        $request->attributes->set('dormitory_admin', $admin);

        return $next($request);
    }
}